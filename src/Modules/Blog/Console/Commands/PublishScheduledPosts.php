<?php

declare(strict_types=1);

namespace Tagler\Modules\Blog\Console\Commands;

use App\Enums\ModuleEnum;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Blog\Services\Contracts\PostServiceContract;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

#[Description('Set scheduled posts to published once their publish time has passed')]
#[Signature('tagler:blog:publish-scheduled')]
class PublishScheduledPosts extends Command
{
    public function handle(PostServiceContract $service): int
    {
        if (modules(ModuleEnum::Blog)->isDisabled()) {
            $this->components->info('The blog module is off. No post is published.');

            return Command::SUCCESS;
        }

        $count = $service->publishDueScheduled(LocalDateFormatter::now());

        $this->components->info("Published {$count} scheduled post(s).");

        return Command::SUCCESS;
    }
}
