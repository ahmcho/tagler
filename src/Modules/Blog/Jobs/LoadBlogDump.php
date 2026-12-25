<?php

namespace Tagler\Modules\Blog\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServiceContract;

/**
 * Loads an uploaded dump into the import server, on the worker of the imports.
 */
class LoadBlogDump implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public bool $failOnTimeout = true;

    public function __construct(
        public readonly string $runId,
        public readonly int $userId,
        public readonly BlogImportSourceEnum $source,
        public readonly string $uploadId,
        public readonly string $fileName,
    ) {
        $this->onConnection('blog-import');
    }

    public function handle(BlogDumpServiceContract $service): void
    {
        $service->run($this->runId, $this->source, $this->uploadId, $this->fileName, $this->userId);
    }

    /**
     * The service handles every error, so this runs only after a timeout or when the worker was stopped.
     */
    public function failed(): void
    {
        app(BlogDumpServiceContract::class)->abandon($this->runId, $this->uploadId, $this->userId);
    }
}
