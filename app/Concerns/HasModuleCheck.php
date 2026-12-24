<?php

namespace App\Concerns;

use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * For the policies of a toggleable module. Denies every ability while the module is off, before any permission check.
 */
trait HasModuleCheck
{
    public function before(User $user): ?Response
    {
        return modules($this->module())->isEnabled()
            ? null
            : Response::deny(message: __('modules.disabled'));
    }

    abstract protected function module(): ModuleEnum;
}
