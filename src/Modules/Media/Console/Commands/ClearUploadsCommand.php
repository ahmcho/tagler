<?php

namespace Tagler\Modules\Media\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;
use Tagler\Modules\Media\Services\ChunkedUploadService;

#[Signature('tagler:media:clear-uploads
                            {--hours= : Delete the uploads that got no chunk for this many hours. Without it, the value of the configuration applies}')]
#[Description('Delete the unfinished chunked uploads of all features. The scheduler runs it every hour')]
class ClearUploadsCommand extends Command
{
    public function handle(ChunkedUploadService $uploads): int
    {
        $hours = $this->option('hours') ?? config('modules.media.chunked_upload.keep_hours');

        // Less than one hour could delete an upload that is still in progress.
        if (filter_var($hours, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $this->components->error('The hours must be a whole number of 1 or more.');

            return Command::FAILURE;
        }

        $deleted = $uploads->deleteStale((int) $hours);

        $this->components->info("Deleted {$deleted['files']} unfinished upload(s), ".Number::fileSize($deleted['bytes'], 1).'.');

        return Command::SUCCESS;
    }
}
