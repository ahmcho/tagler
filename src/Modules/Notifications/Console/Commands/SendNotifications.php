<?php

declare(strict_types=1);

namespace Tagler\Modules\Notifications\Console\Commands;

use App\Enums\ModuleEnum;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Notifications\Services\Contracts\DeliveryServiceContract;

#[Description('Start the due notifications and give the waiting deliveries to the queue, within the limits')]
#[Signature('tagler:notifications:send')]
class SendNotifications extends Command
{
    public function handle(DeliveryServiceContract $service): int
    {
        if (modules(ModuleEnum::Notifications)->isDisabled()) {
            $service->stop();
            $this->components->info('The notifications module is off. Nothing is sent.');

            return Command::SUCCESS;
        }

        $count = $service->run();

        $this->components->info("Queued {$count} notification(s).");

        return Command::SUCCESS;
    }
}
