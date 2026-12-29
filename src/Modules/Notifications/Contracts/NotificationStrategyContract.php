<?php

namespace Tagler\Modules\Notifications\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushMessage;
use RuntimeException;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Models\Subscriber;

/**
 * What is different for each channel. The queue, the limits, the retries and the delivery log are the same for all.
 */
interface NotificationStrategyContract
{
    /**
     * The Laravel notification channel that sends.
     */
    public function driver(): string;

    /**
     * Keeps only the subscribers that this channel can reach.
     *
     * @param  Builder<Subscriber>  $query
     */
    public function limitToReachable(Builder $query): void;

    /**
     * Without a subscriber, the message is a test or a preview.
     */
    public function build(NotificationMessage $message, ?Subscriber $subscriber = null): MailMessage|WebPushMessage;

    /**
     * Reads the answer of the driver. Null when the message is sent, or the reason when a retry cannot help.
     *
     * @throws RuntimeException when a retry can help
     */
    public function failure(mixed $response): ?string;
}
