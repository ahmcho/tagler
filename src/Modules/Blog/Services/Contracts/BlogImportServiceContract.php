<?php

namespace Tagler\Modules\Blog\Services\Contracts;

use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Support\Import\ConnectionSettings;

interface BlogImportServiceContract
{
    /**
     * Connects to the old database. Null when it works and belongs to the chosen CMS, else the reason.
     */
    public function test(ConnectionSettings $settings): ?BlogImportErrorEnum;

    /**
     * Queues an analysis or an import.
     *
     * @return array<string, mixed>|null the state of the new run, or null while another run is active
     */
    public function start(BlogImportKindEnum $kind, ConnectionSettings $settings, int $userId): ?array;

    /**
     * The last run of the user.
     *
     * @return array<string, mixed>|null
     */
    public function state(int $userId): ?array;

    /**
     * Stops the active run of the user.
     */
    public function cancel(int $userId): void;

    /**
     * Does the work of a run in the queue worker. It handles every error, so a job never fails with a trace that
     * could hold connection data.
     */
    public function run(string $runId, BlogImportKindEnum $kind, ConnectionSettings $settings, int $userId): void;

    /**
     * Ends a run whose worker was stopped.
     */
    public function abandon(string $runId): void;
}
