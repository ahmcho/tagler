<?php

namespace Tagler\Modules\Transfer\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;

/**
 * Only an Admin, who also holds the permission. An export holds private files, and an import can bring PHP code of
 * pages and posts to the server.
 */
class TransferRunPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $this->isAllowed($user, 'transfer.export') || $this->isAllowed($user, 'transfer.import'));
    }

    public function export(User $user): Response
    {
        return $this->check(allowed: $this->isAllowed($user, 'transfer.export'));
    }

    public function import(User $user): Response
    {
        return $this->check(allowed: $this->isAllowed($user, 'transfer.import'));
    }

    private function isAllowed(User $user, string $permission): bool
    {
        return $user->hasRole(config('modules.auth.admin_role_name')) && $user->can($permission);
    }
}
