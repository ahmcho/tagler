<?php

namespace Tagler\Modules\Notifications\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Notifications\Contracts\NotificationStrategyContract;
use Tagler\Modules\Notifications\Enums\DeliveryStatusEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Models\NotificationDelivery;
use Tagler\Modules\Notifications\Models\NotificationMessage;

interface NotificationDeliveryRepositoryContract extends EloquentRepositoryContract
{
    /**
     * How many subscribers of the audience the channel can reach now.
     */
    public function countRecipients(NotificationMessage $message, NotificationStrategyContract $strategy): int;

    /**
     * Adds one waiting row for each subscriber that the channel can reach. Returns the number of rows.
     */
    public function addRecipients(NotificationMessage $message, NotificationChannelEnum $channel, NotificationStrategyContract $strategy): int;

    public function isReachable(NotificationDelivery $delivery, NotificationStrategyContract $strategy): bool;

    /**
     * Changes the oldest waiting rows of messages in the status Sending to Queued, and returns them.
     *
     * @return Collection<int, NotificationDelivery>
     */
    public function claimWaiting(NotificationChannelEnum $channel, ?int $limit): Collection;

    public function countQueued(NotificationChannelEnum $channel): int;

    public function countQueuedSince(NotificationChannelEnum $channel, CarbonInterface $since): int;

    /**
     * Changes the status of a row only while it is in the queue. False when it was already cancelled or finished.
     */
    public function closeQueued(NotificationDelivery $delivery, DeliveryStatusEnum $status, ?string $error = null): bool;

    /**
     * Cancels everything that is not sent yet.
     */
    public function cancelOpen(NotificationMessage $message): int;

    /**
     * Cancels the open rows whose subscriber was deleted.
     */
    public function cancelWithoutSubscriber(): int;

    public function retryFailed(NotificationMessage $message): int;

    /**
     * @return array<string, array<string, int>> Channel => status => number of rows
     */
    public function totals(NotificationMessage $message): array;
}
