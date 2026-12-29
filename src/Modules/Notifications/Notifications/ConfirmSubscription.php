<?php

namespace Tagler\Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Support\SubscriptionLink;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

/**
 * Asks the owner of an email address to confirm it. It goes on the default queue, so a large send does not delay it.
 */
#[DeleteWhenMissingModels]
class ConfirmSubscription extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly ?int $anonymousId = null)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(Subscriber $subscriber): array
    {
        return ['mail'];
    }

    public function toMail(Subscriber $subscriber): MailMessage
    {
        $site = setting()->string(SettingKeyEnum::AppName);

        return (new MailMessage)
            ->subject(__('notifications.confirm_email.subject', ['site' => $site]))
            ->view(['notifications.confirm', 'notifications.confirm-text'], [
                'site' => $site,
                'url' => SubscriptionLink::confirm($subscriber, $this->anonymousId),
                'days' => (int) config('modules.notifications.confirmation.expires_days'),
            ]);
    }
}
