<?php

namespace Tagler\Modules\Notifications\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Notifications\Enums\SubscriberStatusEnum;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Repositories\Contracts\SubscriberRepositoryContract;

class SubscriberRepository extends EloquentRepository implements SubscriberRepositoryContract
{
    public function __construct(Subscriber $model)
    {
        parent::__construct($model);
    }

    public function moveBrowsers(Subscriber $from, Subscriber $to): void
    {
        $from->pushSubscriptions()->update(['subscribable_id' => $to->id]);
    }

    public function deleteBrowsers(Subscriber $subscriber): void
    {
        $subscriber->pushSubscriptions()->delete();
    }

    public function removeUnconfirmedEmails(CarbonInterface $sentBefore): int
    {
        return $this->model->newQuery()
            ->whereNotNull('email')
            ->whereNull(['email_confirmed_at', 'unsubscribed_at'])
            ->where('confirmation_sent_at', '<', $sentBefore)
            ->update(['email' => null, 'name' => null, 'confirmation_sent_at' => null]);
    }

    public function deleteUnreachable(): int
    {
        return $this->model->newQuery()
            ->whereNull('email')
            ->whereDoesntHave('pushSubscriptions')
            ->delete();
    }

    /**
     * The status and the list need the number of browsers.
     *
     * @param  Builder<Subscriber>  $query
     * @param  array<string, mixed>  $params
     */
    protected function customizeQuery(Builder $query, array $params): void
    {
        $query->withCount('pushSubscriptions');
    }

    /**
     * Matches the email address or the name, case-insensitive.
     *
     * @param  Builder<Subscriber>  $query
     */
    protected function addSearchCondition(Builder $query, mixed $term): void
    {
        $term = trim((string) $term);

        if ($term !== '') {
            $query->whereAny(['email', 'name'], 'ilike', "%{$term}%");
        }
    }

    /**
     * The same rules as `Subscriber::status()`.
     *
     * @param  Builder<Subscriber>  $query
     */
    protected function addStatusCondition(Builder $query, mixed $status): void
    {
        match (SubscriberStatusEnum::tryFrom((string) $status)) {
            SubscriberStatusEnum::Active => $query->whereNull('unsubscribed_at')
                ->where(fn (Builder $reachable) => $reachable->whereNotNull('email_confirmed_at')->orWhereHas('pushSubscriptions')),
            SubscriberStatusEnum::Unconfirmed => $query->whereNull(['unsubscribed_at', 'email_confirmed_at'])
                ->whereDoesntHave('pushSubscriptions'),
            SubscriberStatusEnum::Unsubscribed => $query->whereNotNull('unsubscribed_at'),
            null => null,
        };
    }
}
