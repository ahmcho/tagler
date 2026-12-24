<?php

namespace Tagler\Modules\Transfer\Services\Contracts;

use App\Models\User;
use Closure;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Enums\TransferStepEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;

interface TransferServiceContract
{
    /**
     * Sends a run to the queue and returns its state. Null while another run waits or works.
     *
     * @param  string|null  $path  The zip of an import
     * @return array<string, mixed>|null
     */
    public function start(TransferKindEnum $kind, User $user, ?string $path = null): ?array;

    /**
     * Does the export or the import, then clears the caches and writes the logs. The job and the commands call it.
     *
     * @param  Closure(TransferStepEnum, int, int): void|null  $onProgress
     * @return array<string, mixed> the numbers of the run
     *
     * @throws TransferException
     */
    public function run(TransferKindEnum $kind, string $path, ?User $user = null, ?string $queuedId = null, ?Closure $onProgress = null): array;

    /**
     * Ends a queued run whose job stopped without a result, for example after a timeout.
     */
    public function abandon(string $id, TransferKindEnum $kind, ?User $user): void;

    /**
     * @return array<string, mixed>|null
     */
    public function state(): ?array;

    /**
     * What a zip holds. Throws and logs a failed import when this server cannot import it.
     *
     * @return array{app_name: string, source_url: string, created_at: string, tables: array<string, int>, files: int, missing_files: int}
     *
     * @throws TransferException
     */
    public function inspect(string $path, ?User $user = null): array;

    /**
     * A path for a new export in the folder of the module.
     */
    public function newExportPath(): string;

    /**
     * The path of the newest export.
     */
    public function latestExport(): ?string;
}
