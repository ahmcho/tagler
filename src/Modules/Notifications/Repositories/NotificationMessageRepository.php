<?php

namespace Tagler\Modules\Notifications\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Notifications\Enums\DeliveryStatusEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Repositories\Contracts\NotificationMessageRepositoryContract;

class NotificationMessageRepository extends EloquentRepository implements NotificationMessageRepositoryContract
{
    public function __construct(NotificationMessage $model)
    {
        parent::__construct($model);
    }

    public function lock(int $id): NotificationMessage
    {
        /** @var NotificationMessage */
        return $this->model->newQuery()->lockForUpdate()->findOrFail($id);
    }

    public function withStatus(NotificationStatusEnum $status): Collection
    {
        return $this->model->newQuery()->where('status', $status)->orderBy('id')->get();
    }

    public function dueScheduled(CarbonInterface $now): Collection
    {
        return $this->model->newQuery()
            ->where('status', NotificationStatusEnum::Scheduled)
            ->where('scheduled_at', '<=', $now)
            ->orderBy('scheduled_at')
            ->get();
    }

    public function completed(): Collection
    {
        return $this->model->newQuery()
            ->where('status', NotificationStatusEnum::Sending)
            ->whereDoesntHave('deliveries', fn (Builder $query) => $query->whereIn('status', [DeliveryStatusEnum::Waiting, DeliveryStatusEnum::Queued]))
            ->get();
    }

    /**
     * @param  Builder<NotificationMessage>  $query
     * @param  array<string, mixed>  $params
     */
    protected function customizeQuery(Builder $query, array $params): void
    {
        $query->withCount([
            'deliveries',
            'deliveries as sent_count' => fn (Builder $deliveries) => $deliveries->where('status', DeliveryStatusEnum::Sent),
            'deliveries as failed_count' => fn (Builder $deliveries) => $deliveries->where('status', DeliveryStatusEnum::Failed),
        ]);
    }

    /**
     * @param  Builder<NotificationMessage>  $query
     */
    protected function addSearchCondition(Builder $query, mixed $term): void
    {
        $term = trim((string) $term);

        if ($term !== '') {
            $query->where('title', 'ilike', "%{$term}%");
        }
    }
}
