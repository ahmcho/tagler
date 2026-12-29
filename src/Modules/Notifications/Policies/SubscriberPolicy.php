<?php

namespace Tagler\Modules\Notifications\Policies;

use App\Concerns\HasModuleCheck;
use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Notifications\Models\Subscriber;

class SubscriberPolicy
{
    use HasModuleCheck, HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('subscribers.index'));
    }

    public function create(User $user): Response
    {
        return $this->check(allowed: $user->can('subscribers.store'));
    }

    public function update(User $user, Subscriber $subscriber): Response
    {
        return $this->check(allowed: $user->can('subscribers.update'));
    }

    public function delete(User $user, Subscriber $subscriber): Response
    {
        return $this->check(allowed: $user->can('subscribers.destroy'));
    }

    protected function module(): ModuleEnum
    {
        return ModuleEnum::Notifications;
    }
}
