<?php

namespace Tagler\Modules\Blog\Services\Contracts;

use Illuminate\Http\UploadedFile;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Models\BlogImportDump;

interface BlogDumpServiceContract
{
    /**
     * Null when dumps can be loaded, else the reason.
     */
    public function unavailableReason(BlogImportSourceEnum $source): ?BlogImportErrorEnum;

    public function find(BlogImportSourceEnum $source): ?BlogImportDump;

    /**
     * Adds a chunk to an upload and returns the new size.
     */
    public function append(int $userId, string $uploadId, int $offset, UploadedFile $chunk): int;

    /**
     * Queues the load of an uploaded dump. The loaded dump of the same system stays until the new one is complete.
     *
     * @return array<string, mixed>|null the state of the new run, or null while another run is active
     *
     * @throws BlogImportException when dumps cannot be loaded, or the upload does not exist
     */
    public function start(BlogImportSourceEnum $source, string $uploadId, string $fileName, int $userId): ?array;

    /**
     * Does the work of a run in the queue worker.
     */
    public function run(string $runId, BlogImportSourceEnum $source, string $uploadId, string $fileName, int $userId): void;

    /**
     * Ends a run whose worker was stopped.
     */
    public function abandon(string $runId, string $uploadId, int $userId): void;

    /**
     * Deletes the database that the last import of the user used. False when that run is not a completed import from a
     * loaded dump.
     *
     * @throws BlogImportException when the server fails
     */
    public function drop(int $userId): bool;
}
