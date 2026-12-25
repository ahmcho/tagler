<?php

namespace Tagler\Modules\Blog\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tagler\Modules\Blog\Concerns\HasImportRun;
use Tagler\Modules\Blog\Enums\BlogImportDriverEnum;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Enums\BlogImportStatusEnum;
use Tagler\Modules\Blog\Enums\BlogImportStepEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Jobs\LoadBlogDump;
use Tagler\Modules\Blog\Models\BlogImportDump;
use Tagler\Modules\Blog\Repositories\Contracts\BlogImportDumpRepositoryContract;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServerContract;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServiceContract;
use Tagler\Modules\Blog\Services\Contracts\BlogImportServiceContract;
use Tagler\Modules\Blog\Support\Import\BlogImportFiles;
use Tagler\Modules\Blog\Support\Import\BlogImportState;
use Tagler\Modules\Blog\Support\Import\ConnectionSettings;
use Tagler\Modules\Media\Services\ChunkedUploadService;

/**
 * Keeps one loaded dump for each old system. The import reads it through the same connection check as any other
 * database, with the login that the dialog shows.
 */
class BlogDumpService implements BlogDumpServiceContract
{
    use HasImportRun;

    /** Keeps these uploads apart from the ones of other features. */
    private const string UPLOAD_SCOPE = 'blog-dump';

    public function __construct(
        private readonly BlogDumpServerContract $server,
        private readonly BlogImportServiceContract $imports,
        private readonly BlogImportDumpRepositoryContract $dumps,
        private readonly BlogImportState $state,
        private readonly BlogImportFiles $files,
        private readonly ChunkedUploadService $uploads,
    ) {}

    public function unavailableReason(BlogImportSourceEnum $source): ?BlogImportErrorEnum
    {
        return $this->server->unavailableReason($source);
    }

    public function find(BlogImportSourceEnum $source): ?BlogImportDump
    {
        return $this->dumps->findBySource($source);
    }

    public function append(int $userId, string $uploadId, int $offset, UploadedFile $chunk): int
    {
        return $this->uploads->append(self::UPLOAD_SCOPE, $userId, $uploadId, $offset, $chunk);
    }

    public function start(BlogImportSourceEnum $source, string $uploadId, string $fileName, int $userId): ?array
    {
        $error = is_file($this->uploads->path(self::UPLOAD_SCOPE, $userId, $uploadId))
            ? $this->unavailableReason($source)
            : BlogImportErrorEnum::DumpInvalid;

        if ($error !== null) {
            throw new BlogImportException($error);
        }

        $runId = $this->state->start($userId, BlogImportKindEnum::Dump, $source);

        if ($runId === null) {
            return null;
        }

        LoadBlogDump::dispatch($runId, $userId, $source, $uploadId, $fileName);

        return $this->state->forUser($userId);
    }

    public function run(string $runId, BlogImportSourceEnum $source, string $uploadId, string $fileName, int $userId): void
    {
        try {
            $this->finishRun($runId, function () use ($runId, $source, $uploadId, $fileName, $userId): null {
                $this->state->progress($runId, BlogImportStepEnum::Connecting);
                $name = $source->value.'_'.Str::lower(Str::random(10));
                $this->files->rememberDump($runId, $source, $name);

                $this->server->load(
                    source: $source,
                    name: $name,
                    path: $this->uploads->path(self::UPLOAD_SCOPE, $userId, $uploadId),
                    progress: fn (int $percent) => $this->state->progress($runId, BlogImportStepEnum::Loading, $percent, 100),
                );

                $this->state->progress($runId, BlogImportStepEnum::Checking);
                $this->save($runId, $source, $name, $fileName);

                return null;
            });
        } finally {
            $this->uploads->delete(self::UPLOAD_SCOPE, $userId, $uploadId);
        }
    }

    public function abandon(string $runId, string $uploadId, int $userId): void
    {
        $this->imports->abandon($runId);
        $this->uploads->delete(self::UPLOAD_SCOPE, $userId, $uploadId);
    }

    public function drop(int $userId): bool
    {
        $run = $this->state->current();
        $isImported = $run !== null
            && $run['user_id'] === $userId
            && $run['kind'] === BlogImportKindEnum::Import->value
            && $run['status'] === BlogImportStatusEnum::Completed->value;
        $dump = $isImported && isset($run['summary']['dump_id']) ? $this->dumps->findByIds([$run['summary']['dump_id']])->first() : null;

        if (! $dump instanceof BlogImportDump) {
            return false;
        }

        $this->server->drop($dump->source, $dump->database);
        $this->dumps->deleteById($dump);
        activity()->event('import_dump_dropped')
            ->withProperties(['attributes' => ['source' => $dump->source->value, 'file_name' => $dump->file_name]])
            ->log('import_dump_dropped');

        return true;
    }

    /**
     * Checks the tables with the new login, as an import does, and only then replaces the old dump.
     */
    private function save(string $runId, BlogImportSourceEnum $source, string $name, string $fileName): void
    {
        $prefix = $this->server->prefix($source, $name) ?? throw new BlogImportException(BlogImportErrorEnum::WrongSource);
        $password = $this->server->createLogin($source, $name);
        $connection = config("database.connections.{$source->connection()}");

        $error = $this->imports->test(new ConnectionSettings(
            source: $source,
            driver: BlogImportDriverEnum::MySql,
            host: (string) $connection['host'],
            port: (int) $connection['port'],
            database: $name,
            username: $name,
            password: $password,
            prefix: $prefix,
            siteUrl: '',
        ));

        if ($error !== null) {
            throw new BlogImportException($error);
        }

        $old = $this->dumps->findBySource($source);

        // The last chance to cancel.
        $this->state->ensureActive($runId);

        // A new record, because the result of an earlier import points to the old one by its id.
        if ($old !== null) {
            $this->dumps->deleteById($old);
        }

        $this->dumps->create([
            'source' => $source,
            'file_name' => $fileName,
            'database' => $name,
            'username' => $name,
            'password' => $password,
            'prefix' => $prefix,
        ]);

        if ($old === null) {
            return;
        }

        try {
            $this->server->drop($source, $old->database);
        } catch (BlogImportException) {
            // The new dump is ready, so this must not report a failed load.
            Log::channel('blog')->error('Blog import: the replaced database stays on the server for dumps.', ['database' => $old->database]);
        }
    }
}
