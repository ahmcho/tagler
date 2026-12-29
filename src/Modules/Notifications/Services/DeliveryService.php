<?php

namespace Tagler\Modules\Notifications\Services;

use App\Enums\ModuleEnum;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tagler\Modules\Notifications\Enums\DeliveryStatusEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Exceptions\NotificationStatusException;
use Tagler\Modules\Notifications\Models\NotificationDelivery;
use Tagler\Modules\Notifications\Notifications\DeliverMessage;
use Tagler\Modules\Notifications\Repositories\Contracts\NotificationDeliveryRepositoryContract;
use Tagler\Modules\Notifications\Repositories\Contracts\NotificationMessageRepositoryContract;
use Tagler\Modules\Notifications\Services\Contracts\DeliveryServiceContract;
use Tagler\Modules\Notifications\Services\Contracts\NotificationMessageServiceContract;
use Tagler\Modules\Notifications\Support\NotificationStrategyFactory;

class DeliveryService implements DeliveryServiceContract
{
    public function __construct(
        private readonly NotificationMessageServiceContract $messageService,
        private readonly NotificationMessageRepositoryContract $messages,
        private readonly NotificationDeliveryRepositoryContract $deliveries,
        private readonly NotificationStrategyFactory $strategies,
    ) {}

    public function run(): int
    {
        $this->startDue();
        $this->deliveries->cancelWithoutSubscriber();

        $queued = 0;

        foreach (NotificationChannelEnum::cases() as $channel) {
            $queued += $this->queueWaiting($channel);
        }

        $this->closeCompleted();

        return $queued;
    }

    public function stop(): void
    {
        foreach ($this->messages->withStatus(NotificationStatusEnum::Sending) as $message) {
            $this->ignoreStatusChange(fn () => $this->messageService->cancel($message));
        }

        foreach ($this->messages->dueScheduled(now()) as $message) {
            $this->ignoreStatusChange(fn () => $this->messageService->unschedule($message));
        }
    }

    public function mayStillSend(NotificationDelivery $delivery): bool
    {
        $delivery->refresh();

        if ($delivery->status !== DeliveryStatusEnum::Queued) {
            return false;
        }

        $allowed = modules(ModuleEnum::Notifications)->isEnabled()
            && $delivery->message->status === NotificationStatusEnum::Sending
            && $this->deliveries->isReachable($delivery, $this->strategies->make($delivery->channel));

        if (! $allowed) {
            $this->close($delivery, DeliveryStatusEnum::Cancelled);
        }

        return $allowed;
    }

    public function finish(NotificationDelivery $delivery, ?string $error): void
    {
        $this->close($delivery, $error === null ? DeliveryStatusEnum::Sent : DeliveryStatusEnum::Failed, $error);
    }

    private function startDue(): void
    {
        foreach ($this->messages->dueScheduled(now()) as $message) {
            $this->ignoreStatusChange(fn () => $this->messageService->send($message));
        }
    }

    /**
     * The jobs that are still in the queue use up the limit of the minute. A worker that was off for an hour then
     * does not send everything at once.
     */
    private function queueWaiting(NotificationChannelEnum $channel): int
    {
        /** @var array{per_minute: int|null, per_day: int|null} $limits */
        $limits = config("modules.notifications.limits.{$channel->value}");
        $free = [];

        if ($limits['per_minute'] !== null) {
            $free[] = $limits['per_minute'] - $this->deliveries->countQueued($channel);
        }

        if ($limits['per_day'] !== null) {
            $free[] = $limits['per_day'] - $this->deliveries->countQueuedSince($channel, now()->subDay());
        }

        $limit = $free === [] ? null : min($free);

        if ($limit !== null && $limit <= 0) {
            return 0;
        }

        $claimed = $this->deliveries->claimWaiting($channel, $limit);

        foreach ($claimed as $delivery) {
            $delivery->subscriber?->notify(new DeliverMessage($delivery->withoutRelations()));
        }

        return $claimed->count();
    }

    private function closeCompleted(): void
    {
        foreach ($this->messages->completed() as $message) {
            $this->messages->update($message, ['status' => NotificationStatusEnum::Sent, 'finished_at' => now()]);

            Log::channel('notifications')->info('Notification finished.', [
                'message_id' => $message->id,
                'totals' => $this->deliveries->totals($message),
            ]);
        }
    }

    /**
     * The log has the id of the subscriber, not the address. Mail servers repeat the address in their errors.
     */
    private function close(NotificationDelivery $delivery, DeliveryStatusEnum $status, ?string $error = null): void
    {
        $email = $delivery->subscriber?->email;
        $error = $error === null ? null : Str::limit($email === null ? $error : str_ireplace($email, '***', $error), 1000);

        if (! $this->deliveries->closeQueued($delivery, $status, $error)) {
            return;
        }

        Log::channel('notifications')->log($status === DeliveryStatusEnum::Failed ? 'error' : 'info', 'Notification delivery.', [
            'message_id' => $delivery->message_id,
            'title' => $delivery->message->title,
            'source' => 'manual',
            'channel' => $delivery->channel->value,
            'subscriber_id' => $delivery->subscriber_id,
            'status' => $status->value,
            'error' => $error,
        ]);
    }

    /**
     * An admin can change a message between our query and our change. Then the choice of the admin stays.
     */
    private function ignoreStatusChange(\Closure $change): void
    {
        try {
            $change();
        } catch (NotificationStatusException) {
            // Nothing to do.
        }
    }
}
