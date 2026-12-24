<?php

namespace App\Console\Commands\Templates;

use App\Contracts\ModuleServiceContract;
use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;
use Illuminate\Console\Command;

/**
 * The shared steps of the commands that switch a module. A child class gives its signature and the new status.
 */
abstract class SwitchModuleCommand extends Command
{
    public function handle(ModuleServiceContract $modules): int
    {
        $name = (string) $this->argument('module');
        $module = ModuleEnum::tryFrom($name);

        if ($module === null) {
            $this->components->error("No module \"{$name}\".");

            return Command::FAILURE;
        }

        if (! $modules->setStatus($module, $this->status())) {
            $this->components->error("The module \"{$name}\" is always on.");

            return Command::FAILURE;
        }

        $state = $this->status() === ModelStatusEnum::Active ? 'on' : 'off';
        $this->components->info("The module \"{$name}\" is {$state}.");

        return Command::SUCCESS;
    }

    abstract protected function status(): ModelStatusEnum;
}
