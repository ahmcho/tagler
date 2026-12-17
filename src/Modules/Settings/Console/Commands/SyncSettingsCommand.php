<?php

namespace Tagler\Modules\Settings\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;

#[Signature('tagler:settings:sync
                            {--force : Reset every setting to its default value, also the stored ones}')]
#[Description('Add the settings that are missing from the database with their default values. Stored values are kept')]
class SyncSettingsCommand extends Command
{
    public function handle(SettingServiceContract $settings): int
    {
        $written = $settings->syncDefaults((bool) $this->option('force'));

        if ($written === []) {
            $this->components->info('All settings are already in the database.');

            return Command::SUCCESS;
        }

        $this->components->info('Wrote '.count($written).' setting(s): '.implode(', ', $written));

        return Command::SUCCESS;
    }
}
