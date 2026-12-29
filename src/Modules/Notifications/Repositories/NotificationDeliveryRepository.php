<?php

namespace Tagler\Modules\Notifications\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Notifications\Contracts\NotificationStrategyContract;
use Tagler\Modules\Notifications\Enums\DeliveryStatusEnum;
use Tagler\Modules\Notifications\Enums\NotificationAudienceEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Models\NotificationDelivery;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Repositories\Contracts\NotificationDeliveryRepositoryContract;

class NotificationDeliveryRepository extends EloquentRepository implements NotificationDeliveryRepositoryContract
{
    public function __construct(NotificationDelivery $model, private readonly Subscriber $subscriber)
    {
        parent::__construct($model);
    }

    public function countRecipients(NotificationMessage $message, NotificationStrategyContract $strategy): int
    {
        return $this->recipients($message, $strategy)->count();
    }

    /**
     * One INSERT ... SELECT, so a large list needs no memory in PHP.
     */
    public function addRecipients(NotificationMessage $message, NotificationChannelEnum $channel, NotificationStrategyContract $strategy): int
    {
        $rows = $this->recipients($message, $strategy)->toBase()->selectRaw(
            '?::bigint, id, ?, ?, ?::timestamp, ?::timestamp',
            [$message->id, $channel->value, DeliveryStatusEnum::Waiting->value, now(), now()],
        )->orderBy('id');

        return $this->model->newQuery()->toBase()->insertUsing(
            ['message_id', 'subscriber_id', 'channel', 'status', 'created_at', 'updated_at'],
            $rows,
        );
    }

    public function isReachable(NotificationDelivery $delivery, NotificationStrategyContract $strategy): bool
    {
        $query = $this->subscriber->newQuery()->whereKey($delivery->subscriber_id);
        $strategy->limitToReachable($query);

        return $query->exists();
    }

    public function claimWaiting(NotificationChannelEnum $channel, ?int $limit): Collection
    {
        return DB::transaction(function () use ($channel, $limit): Collection {
            $ids = $this->model->newQuery()
                ->where('channel', $channel)
                ->where('status', DeliveryStatusEnum::Waiting)
                ->whereRelation('message', 'status', NotificationStatusEnum::Sending)
                ->orderBy('id')
                ->when($limit !== null, fn (Builder $query) => $query->limit((int) $limit))
                ->lockForUpdate()
                ->pluck('id');

            $this->model->newQuery()->whereKey($ids)->update(['status' => DeliveryStatusEnum::Queued, 'queued_at' => now()]);

            return $this->model->newQuery()->whereKey($ids)->with('subscriber')->orderBy('id')->get();
        });
    }

    public function countQueued(NotificationChannelEnum $channel): int
    {
        return $this->model->newQuery()->where('channel', $channel)->where('status', DeliveryStatusEnum::Queued)->count();
    }

    public function countQueuedSince(NotificationChannelEnum $channel, CarbonInterface $since): int
    {
        return $this->model->newQuery()->where('channel', $channel)->where('queued_at', '>', $since)->count();
    }

    public function closeQueued(NotificationDelivery $delivery, DeliveryStatusEnum $status, ?string $error = null): bool
    {
        return $this->model->newQuery()
            ->whereKey($delivery->id)
            ->where('status', DeliveryStatusEnum::Queued)
            ->update([
                'status' => $status,
                'error' => $error,
                'sent_at' => $status === DeliveryStatusEnum::Sent ? now() : null,
            ]) === 1;
    }

    public function cancelOpen(NotificationMessage $message): int
    {
        return $this->open()->where('message_id', $message->id)->update(['status' => DeliveryStatusEnum::Cancelled]);
    }

    public function cancelWithoutSubscriber(): int
    {
        return $this->open()->whereNull('subscriber_id')->update(['status' => DeliveryStatusEnum::Cancelled]);
    }

    public function retryFailed(NotificationMessage $message): int
    {
        return $this->model->newQuery()
            ->where('message_id', $message->id)
            ->where('status', DeliveryStatusEnum::Failed)
            ->whereNotNull('subscriber_id')
            ->update(['status' => DeliveryStatusEnum::Waiting, 'error' => null]);
    }

    public function totals(NotificationMessage $message): array
    {
        $totals = [];
        $rows = $this->model->newQuery()->toBase()
            ->select(['channel', 'status'])
            ->selectRaw('count(*) as total')
            ->where('message_id', $message->id)
            ->groupBy('channel', 'status')
            ->get();

        foreach ($rows as $row) {
            $totals[$row->channel][$row->status] = (int) $row->total;
        }

        return $totals;
    }

    /**
     * @return Builder<NotificationDelivery>
     */
    private function open(): Builder
    {
        return $this->model->newQuery()->whereIn('status', [DeliveryStatusEnum::Waiting, DeliveryStatusEnum::Queued]);
    }

    /**
     * @return Builder<Subscriber>
     */
    private function recipients(NotificationMessage $message, NotificationStrategyContract $strategy): Builder
    {
        $query = $this->subscriber->newQuery()
            ->when($message->audience === NotificationAudienceEnum::Selected, fn (Builder $selected) => $selected->whereKey($message->subscriber_ids ?? []));
        $strategy->limitToReachable($query);

        return $query;
    }
}
