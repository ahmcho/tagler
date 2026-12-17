<?php

namespace Tagler\Modules\Auth\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Auth\Models\ActivityLog;

class ActivityLogPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('activity-logs.index'));
    }

    public function view(User $user, ActivityLog $activityLog): Response
    {
        return $this->check(allowed: $user->can('activity-logs.index'));
    }
}
