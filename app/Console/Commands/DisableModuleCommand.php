<?php

namespace App\Console\Commands;

use App\Enums\ModuleEnum;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tagler:modules:disable {module : The name of the module, for example blog}')]
#[Description('Switch a module off')]
class DisableModuleCommand extends Command
{
    public function handle(): int
    {
        $name = (string) $this->argument('module');
        $module = ModuleEnum::tryFrom($name);

        if ($module === null) {
            $this->components->error("No module \"{$name}\".");

            return Command::FAILURE;
        }

        if (! modules($module)->disable()) {
            $this->components->error("The module \"{$name}\" is always on.");

            return Command::FAILURE;
        }

        $this->components->info("The module \"{$name}\" is off.");

        return Command::SUCCESS;
    }
}
