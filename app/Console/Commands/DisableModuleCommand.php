<?php

namespace App\Console\Commands;

use App\Console\Commands\Templates\SwitchModuleCommand;
use App\Enums\ModelStatusEnum;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

#[Signature('tagler:modules:disable {module : The name of the module, for example blog}')]
#[Description('Switch a module off')]
class DisableModuleCommand extends SwitchModuleCommand
{
    protected function status(): ModelStatusEnum
    {
        return ModelStatusEnum::Inactive;
    }
}
