<?php

namespace App\Contracts;

use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;

interface ModuleServiceContract
{
    /**
     * An always-on module is enabled without a database read. A module without a row has the state of `ModuleEnum::isOnByDefault()`.
     */
    public function isEnabled(ModuleEnum $module): bool;

    /**
     * Saves the status, and creates the row when it is missing. Returns false, and does nothing, for an always-on module.
     */
    public function setStatus(ModuleEnum $module, ModelStatusEnum $status): bool;

    /**
     * The title and the description are translated to the current locale.
     *
     * @return array{name: string, title: string, description: string, icon: string, is_toggleable: bool, is_enabled: bool}
     */
    public function info(ModuleEnum $module): array;

    /**
     * Writes the config values of every module to the database. The status of an existing row does not change.
     */
    public function sync(): void;
}
