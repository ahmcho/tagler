<?php

namespace Tagler\Modules\Transfer\Services;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\LazyCollection;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Transfer\Enums\TransferDocumentEnum;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Tagler\Modules\Transfer\Enums\TransferStepEnum;
use Tagler\Modules\Transfer\Enums\TransferTableEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use Tagler\Modules\Transfer\Repositories\Contracts\TransferRepositoryContract;
use Tagler\Modules\Transfer\Support\ImportFiles;
use Tagler\Modules\Transfer\Support\TransferFiles;
use Tagler\Modules\Transfer\Support\TransferZip;
use Throwable;

/**
 * Replaces the content of the CMS with the content of a zip. It checks the whole zip first, then copies the files,
 * then replaces the rows in one transaction. The old files go last. An error before the commit changes nothing.
 *
 * @phpstan-type StoredFile array{entry: string, disk: string, path: string}
 */
class TransferImporter
{
    /** Postgres accepts 65535 values in one query. The widest table has about 25 columns. */
    private const int BATCH = 200;

    public function __construct(
        private readonly TransferRepositoryContract $repository,
        private readonly TransferFiles $files,
        private readonly ImportFiles $importFiles,
    ) {}

    /**
     * Opens a zip that this server can import, and returns its manifest.
     *
     * @return array<string, mixed>
     *
     * @throws TransferException
     */
    public function inspect(string $path): array
    {
        return $this->open($path)->manifest();
    }

    /**
     * @param  User|null  $user  The author of the posts whose author has no account here
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     * @param  Closure(string): void  $onBackendPath  Gets the backend path of the zip before anything changes
     * @return array{tables: array<string, int>, files: int, missing_files: int}
     *
     * @throws TransferException
     */
    public function import(string $path, ?User $user, Closure $progress, Closure $onBackendPath): array
    {
        if ($this->settle() === null) {
            throw new TransferException(TransferErrorEnum::Busy, 'the database still works on an earlier import');
        }

        $progress(TransferStepEnum::Checking, 0, 0);

        $zip = $this->open($path);
        $manifest = $zip->manifest();
        $files = $this->check($zip, $progress, $onBackendPath);
        $oldFiles = $this->currentFiles();

        try {
            $this->copyFiles($zip, $files, $progress);
            $this->repository->replace(fn () => $this->replaceRows($zip, $user, $progress));
        } catch (Throwable $exception) {
            $this->settle(isEnded: true);

            throw $exception;
        }

        $this->importFiles->keep();
        $progress(TransferStepEnum::Finishing, 0, 0);
        $this->deleteFiles(array_diff_key($oldFiles, $files));

        return [
            'tables' => $manifest['tables'],
            'files' => count(array_filter($files, fn (array $file): bool => $zip->stat($file['entry']) !== null)),
            'missing_files' => $manifest['missing_files'],
        ];
    }

    /**
     * Brings the files in line with the database after an import that stopped: they stay when its transaction was
     * committed, else the old ones come back.
     *
     * @param  bool  $isEnded  The caller knows that nobody works on the transaction any more
     * @return bool|null true when the import was committed, null while the database still works on it
     */
    public function settle(bool $isEnded = false): ?bool
    {
        $transaction = $this->importFiles->transaction();
        $status = $transaction === null ? null : $this->repository->transactionStatus($transaction);

        if ($status === 'in progress' && ! $isEnded) {
            return null;
        }

        if ($status === 'committed') {
            $this->importFiles->keep();

            return true;
        }

        $this->importFiles->rollBack();

        return false;
    }

    /**
     * @throws TransferException
     */
    private function open(string $path): TransferZip
    {
        $zip = TransferZip::open($path);
        $source = $zip->manifest()['migrations'];
        $target = $this->repository->migrations();
        $different = [...array_diff($source, $target), ...array_diff($target, $source)];

        if ($different !== []) {
            throw new TransferException(TransferErrorEnum::MigrationsDiffer, implode(', ', $different));
        }

        return $zip;
    }

    /**
     * Reads every row once before anything changes.
     *
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     * @param  Closure(string): void  $onBackendPath
     * @return array<string, StoredFile> the files to copy, by disk and path
     *
     * @throws TransferException
     */
    private function check(TransferZip $zip, Closure $progress, Closure $onBackendPath): array
    {
        // The default. A zip without the setting brings it back.
        $onBackendPath('admin');

        $files = [];
        $counts = $zip->manifest()['tables'];
        $total = array_sum($counts);
        $done = 0;

        foreach (TransferTableEnum::cases() as $table) {
            $columns = $this->repository->columns($table);
            sort($columns);
            $count = 0;

            foreach ($zip->rows($table) as $row) {
                $this->checkRow($table, $row, $columns, $onBackendPath);

                foreach ($this->files->of($table, $row) as $file) {
                    $this->files->assertSafe($file['path']);
                    $files[$file['disk'].':'.$file['path']] = $file;
                }

                if (++$count % self::BATCH === 0) {
                    $progress(TransferStepEnum::Checking, $done + $count, $total);
                }
            }

            if ($count !== $counts[$table->value]) {
                throw new TransferException(TransferErrorEnum::InvalidData, "{$table->value} has {$count} rows");
            }

            $done += $count;
        }

        foreach ($zip->rows(TransferDocumentEnum::Users) as $user) {
            if (! is_int($user['id'] ?? null) || ! is_string($user['email'] ?? null)) {
                throw new TransferException(TransferErrorEnum::InvalidData, 'users');
            }
        }

        foreach ($zip->rows(TransferDocumentEnum::Roles) as $role) {
            if (! is_string($role['name'] ?? null) || ! is_array($role['permissions'] ?? null) || $role['permissions'] !== array_filter($role['permissions'], is_string(...))) {
                throw new TransferException(TransferErrorEnum::InvalidData, 'roles');
            }
        }

        $size = array_sum(array_map(fn (array $file): int => $zip->stat($file['entry'])['size'] ?? 0, $files));

        if ($size > disk_free_space(storage_path())) {
            throw new TransferException(TransferErrorEnum::NoSpace, "{$size} bytes");
        }

        return $files;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $columns  sorted
     * @param  Closure(string): void  $onBackendPath
     *
     * @throws TransferException
     */
    private function checkRow(TransferTableEnum $table, array $row, array $columns, Closure $onBackendPath): void
    {
        $keys = array_keys($row);
        sort($keys);

        if ($keys !== $columns || array_filter($row, is_array(...)) !== []) {
            throw new TransferException(TransferErrorEnum::InvalidData, "{$table->value} has other columns");
        }

        if ($table->morphColumn() !== null && ! in_array($row[$table->morphColumn()], $this->contentTypes(), true)) {
            throw new TransferException(TransferErrorEnum::InvalidData, "{$table->value} names a record that is not content");
        }

        if ($table === TransferTableEnum::Settings && $row['key'] === SettingKeyEnum::BackendPath->value) {
            // A wrong path closes the admin panel.
            if (Validator::make($row, ['value' => SettingKeyEnum::BackendPath->rules()])->fails()) {
                throw new TransferException(TransferErrorEnum::InvalidData, 'backend path');
            }

            $onBackendPath((string) $row['value']);
        }
    }

    /**
     * The models whose translations, media and SEO data the zip may hold. Users are not among them.
     *
     * @return list<string>
     */
    private function contentTypes(): array
    {
        return array_map(
            fn (string $model): string => (new $model)->getMorphClass(),
            [Page::class, Post::class, Series::class, Category::class, Tag::class],
        );
    }

    /**
     * @return array<string, StoredFile>
     */
    private function currentFiles(): array
    {
        $files = [];

        foreach ([TransferTableEnum::Settings, TransferTableEnum::Media] as $table) {
            foreach ($this->repository->rows($table) as $row) {
                foreach ($this->files->of($table, $row) as $file) {
                    $disk = (string) ($row['disk'] ?? $file['disk']);
                    $files[$disk.':'.$file['path']] = [...$file, 'disk' => $disk];
                }
            }
        }

        return $files;
    }

    /**
     * @param  array<string, StoredFile>  $files
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     */
    private function copyFiles(TransferZip $zip, array $files, Closure $progress): void
    {
        $done = 0;
        $progress(TransferStepEnum::Files, 0, count($files));

        foreach ($files as $file) {
            // The export counts the files that its own server had lost. Their rows stay, as on that server.
            if ($zip->stat($file['entry']) !== null) {
                $this->importFiles->put($zip, $file['entry'], $file['disk'], $file['path']);
            }

            $progress(TransferStepEnum::Files, ++$done, count($files));
        }
    }

    /**
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     */
    private function replaceRows(TransferZip $zip, ?User $user, Closure $progress): void
    {
        $this->importFiles->recordTransaction($this->repository->transactionId());
        $total = array_sum($zip->manifest()['tables']);
        $done = 0;
        $progress(TransferStepEnum::Data, 0, $total);

        $userIds = $this->userIds($zip);
        $sourceUrl = rtrim($zip->manifest()['source_url'], '/');
        $userMedia = $this->repository->userMedia();
        $this->repository->clear();

        foreach (TransferTableEnum::cases() as $table) {
            $rows = LazyCollection::make(fn () => $zip->rows($table))
                ->map(fn (array $row): array => $this->prepare($table, $row, $userIds, $user?->id, $sourceUrl));

            foreach ($table->isTree() ? $this->levels($table, $rows->all()) : [$rows] as $level) {
                foreach (LazyCollection::make($level)->chunk(self::BATCH) as $batch) {
                    $this->repository->insert($table, array_values($batch->all()));
                    $progress(TransferStepEnum::Data, $done += $batch->count(), $total);
                }
            }
        }

        foreach ($zip->rows(TransferDocumentEnum::Roles) as $role) {
            $this->repository->saveRole($role['name'], array_values($role['permissions']));
        }

        $this->repository->restoreUserMedia($userMedia);
        $this->repository->resetSequences();
    }

    /**
     * The users of the old server that also have an account here, matched by email.
     *
     * @return array<int, int> old id => id on this server
     */
    private function userIds(TransferZip $zip): array
    {
        $emails = [];

        foreach ($zip->rows(TransferDocumentEnum::Users) as $user) {
            $emails[$user['id']] = strtolower($user['email']);
        }

        $ids = $this->repository->userIdsByEmail(array_values($emails));

        return array_filter(array_map(fn (string $email): ?int => $ids[$email] ?? null, $emails));
    }

    /**
     * Changes the values that belong to the old server: the ids of users, the disk and the address of the site.
     *
     * @param  array<string, mixed>  $row
     * @param  array<int, int>  $userIds
     * @return array<string, mixed>
     */
    private function prepare(TransferTableEnum $table, array $row, array $userIds, ?int $fallbackUserId, string $sourceUrl): array
    {
        if ($table->morphColumn() !== null) {
            unset($row['id']);
        }

        if ($table->userColumn() !== null && $row[$table->userColumn()] !== null) {
            // A post needs an author. Who uploaded a file or saved a revision can stay unknown.
            $row[$table->userColumn()] = $userIds[$row[$table->userColumn()]]
                ?? ($table === TransferTableEnum::Posts ? $fallbackUserId : null);
        }

        if ($table === TransferTableEnum::Media) {
            $row['disk'] = $this->files->of($table, $row)[0]['disk'];
        }

        if ($table === TransferTableEnum::PostRevisions) {
            $snapshot = json_decode((string) $row['snapshot'], flags: JSON_THROW_ON_ERROR);

            if (isset($snapshot->author_id)) {
                $snapshot->author_id = $userIds[$snapshot->author_id] ?? $fallbackUserId;
                $row['snapshot'] = json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
        }

        return $this->withNewUrl($row, $sourceUrl);
    }

    /**
     * Texts hold absolute links, for example to an image. The address must end where it ends in the text, so
     * `http://site.az` does not match in `http://site.az.example`.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function withNewUrl(array $row, string $sourceUrl): array
    {
        $targetUrl = rtrim((string) config('app.url'), '/');

        if ($sourceUrl === '' || $sourceUrl === $targetUrl) {
            return $row;
        }

        return array_map(fn (mixed $value): mixed => is_string($value) && str_contains($value, $sourceUrl)
            ? preg_replace_callback('#'.preg_quote($sourceUrl, '#').'(?![A-Za-z0-9:@-]|\.[A-Za-z0-9])#', fn (): string => $targetUrl, $value)
            : $value, $row);
    }

    /**
     * Groups the rows of a tree, parents first.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<list<array<string, mixed>>>
     *
     * @throws TransferException
     */
    private function levels(TransferTableEnum $table, array $rows): array
    {
        $byParent = [];

        foreach ($rows as $row) {
            $byParent[$row['parent_id'] ?? 0][] = $row;
        }

        $levels = [];
        $level = $byParent[0] ?? [];

        while ($level !== []) {
            $levels[] = $level;
            $level = array_merge(...array_map(fn (array $row): array => $byParent[$row['id']] ?? [], $level));
        }

        if (count(array_merge(...$levels)) !== count($rows)) {
            throw new TransferException(TransferErrorEnum::InvalidData, "{$table->value} has a parent that does not exist");
        }

        return $levels;
    }

    /**
     * The import is done, so a file that stays behind is only a warning.
     *
     * @param  array<string, StoredFile>  $files
     */
    private function deleteFiles(array $files): void
    {
        foreach ($files as $file) {
            try {
                Storage::disk($file['disk'])->delete($file['path']);
            } catch (Throwable $exception) {
                Log::channel('transfer')->warning('Import: an old file was not deleted.', [...$file, 'error' => $exception->getMessage()]);
            }
        }
    }
}
