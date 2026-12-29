<?php

namespace Tagler\Modules\Notifications\Strategies;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Messages\MailMessage;
use Symfony\Component\Mime\Email;
use Tagler\Modules\Notifications\Contracts\NotificationStrategyContract;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Support\MessageContent;
use Tagler\Modules\Notifications\Support\SubscriptionLink;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

final readonly class EmailStrategy implements NotificationStrategyContract
{
    public function __construct(private MessageContent $content) {}

    public function driver(): string
    {
        return 'mail';
    }

    public function limitToReachable(Builder $query): void
    {
        $query->whereNull('unsubscribed_at')->whereNotNull('email_confirmed_at');
    }

    public function build(NotificationMessage $message, ?Subscriber $subscriber = null): MailMessage
    {
        $unsubscribeUrl = $subscriber === null ? null : SubscriptionLink::unsubscribe($subscriber);

        $mail = (new MailMessage)
            ->subject($message->title)
            ->view(['notifications.message', 'notifications.message-text'], [
                'title' => $message->title,
                'html' => $this->content->html($message),
                'text' => $this->content->text($message),
                'url' => $message->url,
                'imageUrl' => $this->content->imageUrl($message),
                'site' => setting()->string(SettingKeyEnum::AppName),
                'unsubscribeUrl' => $unsubscribeUrl,
            ]);

        if ($unsubscribeUrl !== null) {
            $mail->withSymfonyMessage(function (Email $email) use ($unsubscribeUrl): void {
                $email->getHeaders()
                    ->addTextHeader('List-Unsubscribe', "<{$unsubscribeUrl}>")
                    ->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
        }

        return $mail;
    }

    /**
     * The mail driver throws when the mail server refuses, so an answer is always a success.
     */
    public function failure(mixed $response): ?string
    {
        return null;
    }
}
