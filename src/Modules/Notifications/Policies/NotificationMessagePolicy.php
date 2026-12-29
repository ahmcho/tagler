<?php

namespace Tagler\Modules\Notifications\Policies;

use App\Concerns\HasModuleCheck;
use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Models\NotificationMessage;

/**
 * The status rules that can change during a request are in `NotificationMessageService`, on the locked row.
 */
class NotificationMessagePolicy
{
    use HasModuleCheck, HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('notifications.index'));
    }

    public function view(User $user, NotificationMessage $message): Response
    {
        return $this->check(allowed: $user->can('notifications.index'));
    }

    public function create(User $user): Response
    {
        return $this->check(allowed: $user->can('notifications.store'));
    }

    /**
     * A scheduled message goes out without another check. Thus its text is also part of the send permission.
     */
    public function update(User $user, NotificationMessage $message): Response
    {
        return $this->check(allowed: $user->can('notifications.update')
            && $message->status->isEditable()
            && ($message->status === NotificationStatusEnum::Draft || $user->can('notifications.send')));
    }

    public function delete(User $user, NotificationMessage $message): Response
    {
        return $this->check(allowed: $user->can('notifications.destroy') && $message->status !== NotificationStatusEnum::Sending);
    }

    public function send(User $user, NotificationMessage $message): Response
    {
        return $this->check(allowed: $user->can('notifications.send'));
    }

    protected function module(): ModuleEnum
    {
        return ModuleEnum::Notifications;
    }
}
