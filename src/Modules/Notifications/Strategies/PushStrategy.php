<?php

namespace Tagler\Modules\Notifications\Strategies;

use Illuminate\Database\Eloquent\Builder;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use RuntimeException;
use Tagler\Modules\Notifications\Contracts\NotificationStrategyContract;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Support\MessageContent;

final readonly class PushStrategy implements NotificationStrategyContract
{
    public function __construct(private MessageContent $content) {}

    public function driver(): string
    {
        return WebPushChannel::class;
    }

    public function limitToReachable(Builder $query): void
    {
        $query->whereNull('unsubscribed_at')->whereHas('pushSubscriptions');
    }

    /**
     * The tag replaces the same message when a retry reaches a browser a second time.
     */
    public function build(NotificationMessage $message, ?Subscriber $subscriber = null): WebPushMessage
    {
        $push = (new WebPushMessage)
            ->title($message->title)
            ->body((string) $message->push_text)
            ->tag("message-{$message->id}")
            ->data(['url' => $message->url ?? config('app.url')]);
        $imageUrl = $this->content->imageUrl($message);

        return $imageUrl === null ? $push : $push->image($imageUrl);
    }

    /**
     * The push driver never throws. It gives one report for each browser, and one success is sufficient. It also
     * deletes the browsers that no longer exist, and a retry cannot help for those.
     */
    public function failure(mixed $response): ?string
    {
        /** @var list<MessageSentReport> $reports */
        $reports = is_array($response) ? $response : [];
        $errors = [];

        foreach ($reports as $report) {
            if ($report->isSuccess()) {
                return null;
            }

            if (! $report->isSubscriptionExpired()) {
                $errors[] = $report->getReason();
            }
        }

        if ($errors !== []) {
            throw new RuntimeException(implode(' ', array_unique($errors)));
        }

        return __('notifications.errors.no_browser');
    }
}
