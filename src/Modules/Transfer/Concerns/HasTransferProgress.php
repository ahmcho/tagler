<?php

namespace Tagler\Modules\Transfer\Concerns;

use App\Models\User;
use Symfony\Component\Console\Helper\ProgressBar;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Enums\TransferStepEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;

/**
 * Runs an export or an import in a command, with one progress bar for each step.
 */
trait HasTransferProgress
{
    /**
     * @return array<string, mixed>|null the numbers of the run, or null after an error
     */
    private function transfer(TransferServiceContract $service, TransferKindEnum $kind, string $path, ?User $user = null): ?array
    {
        $bar = null;
        $active = null;

        $progress = function (TransferStepEnum $step, int $current, int $total) use (&$bar, &$active): void {
            if ($bar === null || $step !== $active) {
                $this->finishBar($bar);
                $active = $step;
                $bar = $this->output->createProgressBar($total);
                $bar->setFormat(' %message:-12s% %current%/%max% [%bar%] %percent:3s%%');
                $bar->setMessage(ucfirst($step->value));
            }

            $bar->setMaxSteps($total);
            $bar->setProgress($current);
        };

        try {
            return $service->run($kind, $path, $user, onProgress: $progress);
        } catch (TransferException $exception) {
            $this->newLine();
            $this->components->error($exception->error->message());
            $this->components->bulletList(["Reason: {$exception->getMessage()}", 'Log: storage/logs/transfer-*.log']);

            return null;
        } finally {
            $this->finishBar($bar);
        }
    }

    private function finishBar(?ProgressBar $bar): void
    {
        if ($bar !== null) {
            $bar->display();
            $this->newLine();
        }
    }
}
