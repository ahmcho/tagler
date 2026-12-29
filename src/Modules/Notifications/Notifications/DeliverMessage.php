<?php

namespace Tagler\Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use NotificationChannels\WebPush\WebPushMessage;
use Tagler\Modules\Notifications\Contracts\NotificationStrategyContract;
use Tagler\Modules\Notifications\Models\NotificationDelivery;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Services\Contracts\DeliveryServiceContract;
use Tagler\Modules\Notifications\Support\NotificationStrategyFactory;
use Throwable;

/**
 * One message to one subscriber on one channel. The strategy of the channel decides what goes out, and the delivery
 * row keeps the result.
 */
#[DeleteWhenMissingModels]
#[Tries(3)]
class DeliverMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly NotificationDelivery $delivery)
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(Subscriber $subscriber): array
    {
        return [$this->strategy()->driver()];
    }

    /**
     * @return list<int> Seconds before the second and the third try
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    /**
     * Minutes can pass in the queue. In that time the admin can cancel, or the person can unsubscribe.
     */
    public function shouldSend(Subscriber $subscriber, string $channel): bool
    {
        return app(DeliveryServiceContract::class)->mayStillSend($this->delivery);
    }

    public function toMail(Subscriber $subscriber): MailMessage
    {
        /** @var MailMessage */
        return $this->strategy()->build($this->delivery->message, $subscriber);
    }

    public function toWebPush(Subscriber $subscriber): WebPushMessage
    {
        /** @var WebPushMessage */
        return $this->strategy()->build($this->delivery->message, $subscriber);
    }

    public function afterSending(Subscriber $subscriber, string $channel, mixed $response): void
    {
        app(DeliveryServiceContract::class)->finish($this->delivery, $this->strategy()->failure($response));
    }

    /**
     * Laravel calls this after the last try.
     */
    public function failed(Throwable $exception): void
    {
        app(DeliveryServiceContract::class)->finish($this->delivery, $exception->getMessage());
    }

    private function strategy(): NotificationStrategyContract
    {
        return app(NotificationStrategyFactory::class)->make($this->delivery->channel);
    }
}
