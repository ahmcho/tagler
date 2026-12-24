<?php

namespace Tagler\Modules\Transfer\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use RuntimeException;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Enums\TransferStatusEnum;
use Tagler\Modules\Transfer\Enums\TransferStepEnum;
use Tagler\Modules\Transfer\Events\TransferProgressed;
use Throwable;

/**
 * The one current run and its progress. It is a file, because `optimize:clear` empties the cache at the end of each
 * run, and the database would hide the progress until the import commits.
 *
 * The process that works holds a file lock. The system releases it when the process stops for any reason, so a run
 * without a lock is a run that died.
 *
 * ponytail: a file lock works for processes on one host. Use a shared lock when workers run on several hosts.
 *
 * @phpstan-type RunState array{id: string, kind: string, status: string, step: string|null, current: int, total: int, summary: array<string, mixed>|null, error: string|null, url: string|null, is_active: bool, updated_at: int}
 */
class TransferRun
{
    /** A queued run that no worker takes for this long no longer blocks a new one. */
    private const int QUEUED_SECONDS = 300;

    /** @var resource|null */
    private $lock = null;

    private float $lastBroadcast = 0;

    /**
     * Saves a run that waits for a worker. Null while another run waits or works.
     *
     * @return RunState|null
     */
    public function queue(TransferKindEnum $kind): ?array
    {
        if (! $this->acquire()) {
            return null;
        }

        try {
            return $this->isWaiting($this->read()) ? null : $this->write($this->newRun($kind, TransferStatusEnum::Queued));
        } finally {
            $this->release();
        }
    }

    /**
     * Starts to work, on a queued run or on a new one. False while another run waits or works. A job also gets false
     * when a newer run replaced the one it was sent for.
     */
    public function begin(TransferKindEnum $kind, ?string $queuedId = null): bool
    {
        if (! $this->acquire()) {
            return false;
        }

        $run = $this->read();
        $canStart = $queuedId === null
            ? ! $this->isWaiting($run)
            : $run !== null && $run['id'] === $queuedId && $run['status'] === TransferStatusEnum::Queued->value;

        if (! $canStart) {
            $this->release();

            return false;
        }

        $this->save([
            ...$this->newRun($kind, TransferStatusEnum::Running),
            ...($queuedId === null ? [] : ['id' => $queuedId]),
        ]);

        return true;
    }

    public function progress(TransferStepEnum $step, int $current = 0, int $total = 0): void
    {
        $run = $this->read();

        // Two updates a second are enough for the eye, and each one is a request to Reverb.
        if ($run === null || ($run['step'] === $step->value && $current < $total && microtime(true) - $this->lastBroadcast < 0.5)) {
            return;
        }

        $this->save([...$run, 'step' => $step->value, 'current' => $current, 'total' => $total]);
    }

    /**
     * The address of the page after the import, because the import can change the backend path.
     */
    public function moveTo(string $url): void
    {
        $run = $this->read();

        if ($run !== null) {
            $this->save([...$run, 'url' => $url]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $summary
     */
    public function finish(?array $summary, ?TransferErrorEnum $error = null): void
    {
        $run = $this->read();

        if ($run !== null) {
            $this->save([
                ...$run,
                'status' => ($error === null ? TransferStatusEnum::Completed : TransferStatusEnum::Failed)->value,
                'summary' => $summary,
                'error' => $error?->value,
            ]);
        }

        $this->release();
    }

    /**
     * The run that works or waits, when it has this id.
     *
     * @return RunState|null
     */
    public function active(string $id): ?array
    {
        $run = $this->read();

        return $run !== null && $run['id'] === $id && $run['is_active'] ? $run : null;
    }

    /**
     * Takes the lock of a run whose process died, so the caller can end it with `finish()`. Null when there is none.
     *
     * @return RunState|null
     */
    public function takeOver(): ?array
    {
        if (! $this->isRunning($this->read()) || ! $this->acquire(attempts: 1)) {
            return null;
        }

        // The run can end between the two lines above.
        $run = $this->read();

        if ($this->isRunning($run)) {
            return $run;
        }

        $this->release();

        return null;
    }

    public function release(): void
    {
        if ($this->lock !== null) {
            fclose($this->lock);
            $this->lock = null;
        }
    }

    /**
     * `is_active` tells the page that no other run can start now.
     *
     * @return RunState|null
     */
    public function current(): ?array
    {
        $run = $this->read();

        return $run !== null && $run['status'] === TransferStatusEnum::Queued->value
            ? [...$run, 'is_active' => $this->isWaiting($run)]
            : $run;
    }

    /**
     * @return RunState
     */
    private function newRun(TransferKindEnum $kind, TransferStatusEnum $status): array
    {
        return [
            'id' => (string) Str::uuid(),
            'kind' => $kind->value,
            'status' => $status->value,
            'step' => null,
            'current' => 0,
            'total' => 0,
            'summary' => null,
            'error' => null,
            'url' => null,
            'is_active' => true,
            'updated_at' => now()->getTimestamp(),
        ];
    }

    /**
     * @param  RunState|null  $run
     */
    private function isWaiting(?array $run): bool
    {
        return $run !== null
            && $run['status'] === TransferStatusEnum::Queued->value
            && now()->getTimestamp() - $run['updated_at'] < self::QUEUED_SECONDS;
    }

    /**
     * @param  RunState|null  $run
     */
    private function isRunning(?array $run): bool
    {
        return $run !== null && $run['status'] === TransferStatusEnum::Running->value;
    }

    /**
     * Writes the state and sends it to the browser. The page also reads the state from a route, so a failed broadcast
     * does not stop the run.
     *
     * @param  RunState  $run
     */
    private function save(array $run): void
    {
        $run = $this->write($run);
        $this->lastBroadcast = microtime(true);

        try {
            event(new TransferProgressed($run));
        } catch (Throwable $exception) {
            Log::channel('transfer')->warning('The progress was not sent.', ['error' => $exception->getMessage()]);
        }
    }

    /**
     * @param  RunState  $run
     * @return RunState
     */
    private function write(array $run): array
    {
        $run['is_active'] = in_array($run['status'], [TransferStatusEnum::Queued->value, TransferStatusEnum::Running->value], true);
        $run['updated_at'] = now()->getTimestamp();
        // Replaces the file in one step, so a reader never sees half of it.
        File::replace($this->path('run.json'), json_encode($run, JSON_THROW_ON_ERROR));

        return $run;
    }

    /**
     * @return RunState|null
     */
    private function read(): ?array
    {
        $path = $this->path('run.json');

        return is_file($path) ? json_decode(File::get($path), true) : null;
    }

    /**
     * A page that reads the state holds the lock for a moment, so one failed attempt does not mean that a run works.
     */
    private function acquire(int $attempts = 10): bool
    {
        $lock = fopen($this->path('run.lock'), 'cb');

        if ($lock === false) {
            throw new RuntimeException('Could not open the lock file.');
        }

        for ($attempt = 1; ! flock($lock, LOCK_EX | LOCK_NB); $attempt++) {
            if ($attempt >= $attempts) {
                fclose($lock);

                return false;
            }

            Sleep::for(50)->milliseconds();
        }

        $this->lock = $lock;

        return true;
    }

    private function path(string $name): string
    {
        $folder = (string) config('modules.transfer.path');
        File::ensureDirectoryExists($folder);

        return $folder.'/'.$name;
    }
}
