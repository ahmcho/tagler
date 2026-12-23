<?php

namespace Tagler\Modules\Blog\Jobs;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Services\Contracts\BlogImportServiceContract;
use Tagler\Modules\Blog\Support\Import\ConnectionSettings;

/**
 * An analysis or an import, on its own queue connection and worker. The settings are encrypted a second time in the
 * property itself, because Telescope records the properties of a job after it decrypts the payload.
 */
class RunBlogImport implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public bool $failOnTimeout = true;

    public function __construct(
        public readonly string $runId,
        public readonly int $userId,
        public readonly BlogImportKindEnum $kind,
        public readonly string $encryptedSettings,
    ) {
        $this->onConnection('blog-import');
    }

    public function handle(BlogImportServiceContract $service): void
    {
        $service->run($this->runId, $this->kind, ConnectionSettings::decrypt($this->encryptedSettings), $this->userId);
    }

    /**
     * The service handles every error, so this runs only after a timeout or when the worker was stopped.
     */
    public function failed(): void
    {
        app(BlogImportServiceContract::class)->abandon($this->runId);
    }
}
