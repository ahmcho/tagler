<?php

namespace Tagler\Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Strategies\EmailStrategy;

/**
 * The email of a message, only for the admin who asks for it. It has no unsubscribe link and no delivery row.
 */
#[DeleteWhenMissingModels]
class TestMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly NotificationMessage $message) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return app(EmailStrategy::class)->build($this->message)
            ->subject(__('notifications.test_subject', ['title' => $this->message->title]));
    }
}
