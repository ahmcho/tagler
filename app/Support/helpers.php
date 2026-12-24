<?php

use App\Contracts\ModuleServiceContract;
use App\Enums\ModuleEnum;
use App\Support\ModuleSelection;

if (! function_exists('modules')) {
    /**
     * With a module, works on that module. Without one, works on all toggleable modules.
     *
     * @throws ValueError when the name is not a module
     */
    function modules(ModuleEnum|string|null $module = null): ModuleSelection
    {
        return new ModuleSelection(
            app(ModuleServiceContract::class),
            is_string($module) ? ModuleEnum::from($module) : $module,
        );
    }
}
