<?php

namespace App\Console\Commands;

use App\Contracts\ModuleServiceContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tagler:modules:sync')]
#[Description('Write the config values of every module to the database. A module that is off stays off')]
class SyncModulesCommand extends Command
{
    public function handle(ModuleServiceContract $modules): int
    {
        $modules->sync();

        $this->components->info('The modules are in the database.');

        return Command::SUCCESS;
    }
}
