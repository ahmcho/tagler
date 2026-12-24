<?php

namespace Tagler\Modules\Transfer\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;
use Tagler\Modules\Transfer\Concerns\HasTransferProgress;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;

#[Signature('tagler:export
                            {--path= : The zip file to write. Without it, the export replaces the one on the Import/Export page}')]
#[Description('Export the settings, content, themes and files of the CMS to a zip, for tagler:import on another server')]
class ExportCommand extends Command
{
    use HasTransferProgress;

    public function handle(TransferServiceContract $service): int
    {
        $path = $this->option('path') ?: $service->newExportPath();

        if (file_exists($path)) {
            $this->components->error("[{$path}] exists already.");

            return Command::FAILURE;
        }

        $summary = $this->transfer($service, TransferKindEnum::Export, $path);

        if ($summary === null) {
            return Command::FAILURE;
        }

        if ($summary['missing_files'] > 0) {
            $this->components->warn("{$summary['missing_files']} file(s) of the media library are not on the disk. The log lists them.");
        }

        $this->components->info("Exported to [{$path}], ".Number::fileSize($summary['bytes'], 1).'.');

        return Command::SUCCESS;
    }
}
