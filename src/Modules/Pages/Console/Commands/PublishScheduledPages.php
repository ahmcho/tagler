<?php

declare(strict_types=1);

namespace Tagler\Modules\Pages\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Pages\Services\Contracts\PageServiceContract;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

#[Description('Set scheduled pages to published once their publish time has passed')]
#[Signature('tagler:pages:publish-scheduled')]
class PublishScheduledPages extends Command
{
    public function handle(PageServiceContract $service): int
    {
        $count = $service->publishDueScheduled(LocalDateFormatter::now());

        $this->components->info("Published {$count} scheduled page(s).");

        return Command::SUCCESS;
    }
}
