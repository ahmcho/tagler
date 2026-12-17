<?php

namespace Tagler\Modules\Auth\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Auth\Models\Permission;

/**
 * Permissions are defined by the modules, so they are read-only here.
 */
class PermissionPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('permissions.index'));
    }

    public function view(User $user, Permission $permission): Response
    {
        return $this->check(allowed: $user->can('permissions.show'));
    }
}
