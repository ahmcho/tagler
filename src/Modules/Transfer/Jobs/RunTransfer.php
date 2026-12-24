<?php

namespace Tagler\Modules\Transfer\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\File;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;

/**
 * An export or an import. It shares the `blog-import` queue connection and its worker, because the default worker
 * stops a job after 90 seconds.
 */
class RunTransfer implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public bool $failOnTimeout = true;

    public function __construct(
        public readonly string $runId,
        public readonly TransferKindEnum $kind,
        public readonly string $path,
        public readonly int $userId,
    ) {
        $this->onConnection('blog-import');
    }

    public function handle(TransferServiceContract $service, UserRepositoryContract $users): void
    {
        try {
            $service->run($this->kind, $this->path, $this->user($users), $this->runId);
        } catch (TransferException) {
            // The service saved and logged the reason. The page shows it.
        } finally {
            $this->deleteUpload();
        }
    }

    /**
     * The service handles every error, so this runs only after a timeout or when the worker was stopped.
     */
    public function failed(): void
    {
        app(TransferServiceContract::class)->abandon($this->runId, $this->kind, $this->user(app(UserRepositoryContract::class)));
        $this->deleteUpload();
    }

    /**
     * Null when somebody deleted the user while the run waited.
     */
    private function user(UserRepositoryContract $users): ?User
    {
        /** @var User|null */
        return $users->findByIds([$this->userId])->first();
    }

    private function deleteUpload(): void
    {
        if ($this->kind === TransferKindEnum::Import) {
            File::delete($this->path);
        }
    }
}
