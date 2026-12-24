<?php

namespace Tagler\Modules\Transfer\Services;

use App\Enums\CacheKeyEnum;
use App\Models\User;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Enums\TransferStepEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use Tagler\Modules\Transfer\Jobs\RunTransfer;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;
use Tagler\Modules\Transfer\Support\TransferRun;
use Throwable;

class TransferService implements TransferServiceContract
{
    public function __construct(
        private readonly TransferRun $run,
        private readonly TransferExporter $exporter,
        private readonly TransferImporter $importer,
        private readonly SettingServiceContract $settings,
    ) {}

    public function start(TransferKindEnum $kind, User $user, ?string $path = null): ?array
    {
        $this->endDeadRun();
        $run = $this->run->queue($kind);

        if ($run !== null) {
            RunTransfer::dispatch($run['id'], $kind, $path ?? $this->newExportPath(), $user->id);
        }

        return $run === null ? null : $this->state();
    }

    public function run(TransferKindEnum $kind, string $path, ?User $user = null, ?string $queuedId = null, ?Closure $onProgress = null): array
    {
        $this->endDeadRun();

        if (! $this->run->begin($kind, $queuedId)) {
            throw new TransferException(TransferErrorEnum::Busy);
        }

        $progress = function (TransferStepEnum $step, int $current = 0, int $total = 0) use ($onProgress): void {
            $this->run->progress($step, $current, $total);
            $onProgress?->__invoke($step, $current, $total);
        };

        try {
            $summary = $kind === TransferKindEnum::Export
                ? $this->exporter->export($path, $progress)
                : $this->importer->import($path, $user, $progress, $this->announceAddress(...));
        } catch (Throwable $exception) {
            $error = $exception instanceof TransferException ? $exception->error : TransferErrorEnum::Unexpected;
            $this->logFailure($kind, $user, $error, $exception);
            $this->run->finish(null, $error);

            throw $exception instanceof TransferException ? $exception : new TransferException($error, previous: $exception);
        }

        $this->complete($kind, $path, $user, $summary);
        $this->run->finish($summary);

        return $summary;
    }

    public function abandon(string $id, TransferKindEnum $kind, ?User $user): void
    {
        if ($this->run->active($id) !== null) {
            $this->end($kind, $user, isEnded: true);
        }
    }

    public function state(): ?array
    {
        $this->endDeadRun();

        return $this->run->current();
    }

    public function inspect(string $path, ?User $user = null): array
    {
        try {
            $manifest = $this->importer->inspect($path);
        } catch (TransferException $exception) {
            $this->logFailure(TransferKindEnum::Import, $user, $exception->error, $exception);

            throw $exception;
        }

        /** @var array{app_name: string, source_url: string, created_at: string, tables: array<string, int>, files: int, missing_files: int} */
        return Arr::only($manifest, ['app_name', 'source_url', 'created_at', 'tables', 'files', 'missing_files']);
    }

    public function newExportPath(): string
    {
        return $this->exportFolder().'/tagler-export-'.now()->format('Ymd-His').'.zip';
    }

    public function latestExport(): ?string
    {
        $exports = File::glob($this->exportFolder().'/*.zip');
        rsort($exports);

        return $exports[0] ?? null;
    }

    /**
     * A worker can stop without a word, for example when the system kills it. The next look at the state ends its run.
     */
    private function endDeadRun(): void
    {
        $run = $this->run->takeOver();

        if ($run !== null) {
            $this->end(TransferKindEnum::from($run['kind']));
        }
    }

    /**
     * Ends a run that gave no result. An import that was committed only needs its last steps.
     */
    private function end(TransferKindEnum $kind, ?User $user = null, bool $isEnded = false): void
    {
        $failure = null;

        try {
            $isSaved = $kind === TransferKindEnum::Import ? $this->importer->settle($isEnded) : false;
        } catch (Throwable $exception) {
            $isSaved = false;
            $failure = $exception;
        }

        if ($isSaved === null) {
            $this->run->release();

            return;
        }

        if ($isSaved) {
            $this->complete($kind, '', $user, []);
            $this->run->finish(null);

            return;
        }

        $this->logFailure($kind, $user, TransferErrorEnum::Unexpected, $failure);
        $this->run->finish(null, TransferErrorEnum::Unexpected);
    }

    /**
     * The result is saved, so a problem here must not report a failed run.
     *
     * @param  array<string, mixed>  $summary
     */
    private function complete(TransferKindEnum $kind, string $path, ?User $user, array $summary): void
    {
        foreach ([
            fn () => $this->clearCaches(),
            fn () => $kind === TransferKindEnum::Export ? $this->deleteOldExports($path) : null,
            fn () => $this->logActivity($kind === TransferKindEnum::Export ? 'cms_exported' : 'cms_imported', $user, $summary),
            fn () => Log::channel('transfer')->info("The {$kind->value} is complete.", ['user_id' => $user?->id, ...$summary]),
        ] as $task) {
            try {
                $task();
            } catch (Throwable $exception) {
                Log::channel('transfer')->error("The {$kind->value} is complete, but a last step failed.", ['error' => $exception->getMessage()]);
            }
        }
    }

    /**
     * `optimize:clear` empties the cache store only. The other lines reach the values that this process still holds.
     * The translations come last: their new version tells each Octane worker to read them again.
     */
    private function clearCaches(): void
    {
        Artisan::call('optimize:clear');

        $this->settings->forgetCache();
        Cache::memo()->forget(CacheKeyEnum::ModulesAll);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app('translation.loader')->forgetAll();
    }

    private function deleteOldExports(string $path): void
    {
        if (dirname($path) === $this->exportFolder()) {
            // `.part` is an export whose process died.
            File::delete(array_diff(File::glob($this->exportFolder().'/*.{zip,part}', GLOB_BRACE), [$path]));
        }
    }

    private function logFailure(TransferKindEnum $kind, ?User $user, TransferErrorEnum $error, ?Throwable $exception = null): void
    {
        Log::channel('transfer')->error("The {$kind->value} failed.", [
            'user_id' => $user?->id,
            'reason' => $error->value,
            'error' => $exception?->getMessage(),
            'at' => $exception === null ? null : $exception->getFile().':'.$exception->getLine(),
        ]);

        try {
            $this->logActivity($kind === TransferKindEnum::Export ? 'cms_export_failed' : 'cms_import_failed', $user, ['reason' => $error->value]);
        } catch (Throwable $failure) {
            Log::channel('transfer')->error('The activity log entry failed.', ['error' => $failure->getMessage()]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function logActivity(string $event, ?User $user, array $attributes): void
    {
        activity()->causedBy($user)->event($event)
            // One level, because the log page shows a value for each attribute.
            ->withProperties(['attributes' => Arr::except([...$attributes, ...($attributes['tables'] ?? [])], 'tables')])
            ->log($event);
    }

    private function announceAddress(string $backendPath): void
    {
        $this->run->moveTo('/'.$backendPath.'/settings/import-export');
    }

    private function exportFolder(): string
    {
        return config('modules.transfer.path').'/exports';
    }
}
