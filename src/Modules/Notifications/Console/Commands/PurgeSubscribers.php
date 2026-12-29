<?php

declare(strict_types=1);

namespace Tagler\Modules\Notifications\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Notifications\Services\Contracts\SubscriberServiceContract;

/**
 * Runs also while the module is off, because it only deletes personal data that the site may not keep.
 */
#[Description('Delete the email addresses that nobody confirmed in time')]
#[Signature('tagler:notifications:purge-subscribers')]
class PurgeSubscribers extends Command
{
    public function handle(SubscriberServiceContract $service): int
    {
        $count = $service->purge();

        $this->components->info("Removed {$count} unconfirmed email address(es).");

        return Command::SUCCESS;
    }
}
