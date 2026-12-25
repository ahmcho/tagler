<?php

namespace Tagler\Modules\Blog\Support\Import;

use App\Enums\CacheKeyEnum;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LogicException;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Enums\BlogImportStatusEnum;
use Tagler\Modules\Blog\Enums\BlogImportStepEnum;
use Tagler\Modules\Blog\Events\BlogImportProgressed;
use Tagler\Modules\Blog\Exceptions\BlogImportCancelledException;
use Throwable;

/**
 * The one current run, its progress and its cancel flag. It uses its own cache store (files by default), because the
 * database cache shares the connection of the import: progress would stay invisible until the commit.
 *
 * @phpstan-type RunState array{id: string, user_id: int, kind: string, source: string, status: string, step: string, current: int, total: int, summary: array<string, mixed>|null, error: string|null, updated_at: int}
 */
class BlogImportState
{
    /** A run that gives no sign for this long has lost its worker, for example after a container restart. */
    private const int STALE_SECONDS = 300;

    /** Seconds that a finished run stays readable. */
    private const int KEEP_SECONDS = 86400;

    private float $lastBroadcast = 0;

    /**
     * Starts a run, or returns null while another one is active.
     */
    public function start(int $userId, BlogImportKindEnum $kind, BlogImportSourceEnum $source): ?string
    {
        return $this->lock()->get(function () use ($userId, $kind, $source): ?string {
            if ($this->isActive()) {
                return null;
            }

            $id = (string) Str::uuid();
            $this->write([
                'id' => $id,
                'user_id' => $userId,
                'kind' => $kind->value,
                'source' => $source->value,
                'status' => BlogImportStatusEnum::Running->value,
                'step' => BlogImportStepEnum::Connecting->value,
                'current' => 0,
                'total' => 0,
                'summary' => null,
                'error' => null,
                'updated_at' => now()->getTimestamp(),
            ]);

            return $id;
        }) ?: null;
    }

    /**
     * @return RunState|null
     */
    public function current(): ?array
    {
        return $this->store()->get(CacheKeyEnum::BlogImportRun->value);
    }

    /**
     * The run without internal values, for its owner.
     *
     * @return array<string, mixed>|null
     */
    public function forUser(int $userId): ?array
    {
        $run = $this->current();

        return $run === null || $run['user_id'] !== $userId ? null : $this->publicState($run);
    }

    /**
     * Saves the progress and sends it to the browser. Stops the run when the user cancelled it.
     *
     * @throws BlogImportCancelledException
     */
    public function progress(string $runId, BlogImportStepEnum $step, int $current = 0, int $total = 0): void
    {
        $run = $this->activeRun($runId);
        $isNewStep = $run['step'] !== $step->value;

        // Two updates a second are enough for the eye, and each one is a request to Reverb.
        if (! $isNewStep && $current < $total && microtime(true) - $this->lastBroadcast < 0.5) {
            return;
        }

        $run = [...$run, 'step' => $step->value, 'current' => $current, 'total' => $total, 'updated_at' => now()->getTimestamp()];
        $this->write($run);
        $this->broadcast($run);
    }

    /**
     * @param  array<string, mixed>|null  $summary
     */
    public function finish(string $runId, BlogImportStatusEnum $status, ?array $summary = null, ?BlogImportErrorEnum $error = null): void
    {
        $run = $this->current();

        if ($run === null || $run['id'] !== $runId || $run['status'] !== BlogImportStatusEnum::Running->value) {
            return;
        }

        $run = [...$run, 'status' => $status->value, 'summary' => $summary, 'error' => $error?->value, 'updated_at' => now()->getTimestamp()];
        $this->write($run);
        $this->broadcast($run);
    }

    /**
     * Asks the worker to stop. A run without a worker stops at once.
     *
     * @return string|null the id of a stale run, whose files the caller must clean up
     */
    public function cancel(int $userId): ?string
    {
        $run = $this->current();

        if ($run === null || $run['user_id'] !== $userId || $run['status'] !== BlogImportStatusEnum::Running->value) {
            return null;
        }

        $this->store()->put(CacheKeyEnum::BlogImportCancelled, $run['id'], self::KEEP_SECONDS);

        if (! $this->isStale($run)) {
            return null;
        }

        $this->finish($run['id'], BlogImportStatusEnum::Cancelled);

        return $run['id'];
    }

    /**
     * @throws BlogImportCancelledException
     */
    public function ensureActive(string $runId): void
    {
        $this->activeRun($runId);
    }

    private function isActive(): bool
    {
        $run = $this->current();

        return $run !== null && $run['status'] === BlogImportStatusEnum::Running->value && ! $this->isStale($run);
    }

    /**
     * @param  RunState  $run
     */
    private function isStale(array $run): bool
    {
        return now()->getTimestamp() - $run['updated_at'] > self::STALE_SECONDS;
    }

    /**
     * @return RunState
     */
    private function activeRun(string $runId): array
    {
        $run = $this->current();

        if ($run === null
            || $run['id'] !== $runId
            || $run['status'] !== BlogImportStatusEnum::Running->value
            || $this->store()->get(CacheKeyEnum::BlogImportCancelled->value) === $runId) {
            throw new BlogImportCancelledException;
        }

        return $run;
    }

    /**
     * @param  RunState  $run
     */
    private function write(array $run): void
    {
        $this->store()->put(CacheKeyEnum::BlogImportRun, $run, self::KEEP_SECONDS);
    }

    /**
     * The browser can also read the state from the status route, so a failed broadcast does not stop the run.
     *
     * @param  RunState  $run
     */
    private function broadcast(array $run): void
    {
        $this->lastBroadcast = microtime(true);

        try {
            event(new BlogImportProgressed($run['user_id'], $this->publicState($run)));
        } catch (Throwable $exception) {
            Log::channel('blog')->warning('Blog import: progress was not sent.', ['error' => $exception->getMessage()]);
        }
    }

    /**
     * @param  RunState  $run
     * @return array<string, mixed>
     */
    private function publicState(array $run): array
    {
        return array_diff_key($run, ['user_id' => true, 'updated_at' => true]);
    }

    /**
     * Two users who start at the same moment get one run.
     */
    private function lock(): Lock
    {
        $store = $this->store()->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('The cache store of the blog import must support locks.');
        }

        return $store->lock(CacheKeyEnum::BlogImportRun->value.'.lock', 10);
    }

    private function store(): Repository
    {
        return Cache::store(config('modules.blog.import.cache_store'));
    }
}
