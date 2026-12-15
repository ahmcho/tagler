<?php

declare(strict_types=1);

namespace App\Modules\Blog\Console\Commands;

use App\Modules\Blog\Services\Contracts\PostServiceContract;
use App\Modules\Settings\Support\LocalDateFormatter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Set scheduled posts to published once their publish time has passed')]
#[Signature('tagler:blog:publish-scheduled')]
class PublishScheduledPosts extends Command
{
    public function handle(PostServiceContract $service): int
    {
        $count = $service->publishDueScheduled(LocalDateFormatter::now());

        $this->components->info("Published {$count} scheduled post(s).");

        return Command::SUCCESS;
    }
}
