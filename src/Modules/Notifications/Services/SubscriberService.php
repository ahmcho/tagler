<?php

namespace Tagler\Modules\Notifications\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Notifications\Enums\SubscriberSourceEnum;
use Tagler\Modules\Notifications\Enums\SubscriberStatusEnum;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Notifications\ConfirmSubscription;
use Tagler\Modules\Notifications\Repositories\Contracts\SubscriberRepositoryContract;
use Tagler\Modules\Notifications\Services\Contracts\SubscriberServiceContract;

/**
 * Owns the consent rules: an email address gets messages only after its owner confirms it.
 */
class SubscriberService extends BaseCrudService implements SubscriberServiceContract
{
    public function __construct(private readonly SubscriberRepositoryContract $subscribers)
    {
        parent::__construct($subscribers);
    }

    public function find(int $id): ?Subscriber
    {
        /** @var Subscriber|null */
        return $this->subscribers->findByIds([$id])->first();
    }

    public function findMany(array $ids): Collection
    {
        /** @var Collection<int, Subscriber> */
        return $this->subscribers->findByIds($ids);
    }

    public function search(string $term): LengthAwarePaginator
    {
        return $this->subscribers->getAllPaginated(
            columns: ['id', 'email'],
            sorting: 'email',
            customConditions: ['search' => $term, 'status' => SubscriberStatusEnum::Active->value],
        );
    }

    public function create(array $payload): Model
    {
        /** @var Subscriber $subscriber */
        $subscriber = $this->subscribers->create([
            ...Arr::only($payload, ['email', 'name', 'locale']),
            'source' => SubscriberSourceEnum::Admin,
        ]);

        $this->sendConfirmation($subscriber);

        return $subscriber;
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        /** @var Subscriber $subscriber */
        $subscriber = $this->subscribers->findById($modelOrModelId);
        $hasNewEmail = $payload['email'] !== $subscriber->email;

        $this->subscribers->update($subscriber, [
            ...Arr::only($payload, ['email', 'name', 'locale']),
            ...($hasNewEmail ? ['email_confirmed_at' => null, 'confirmation_sent_at' => null] : []),
        ]);

        if ($hasNewEmail && $subscriber->email !== null) {
            $this->sendConfirmation($subscriber);
        }

        return $subscriber;
    }

    /**
     * The browsers go first, because they have no foreign key.
     */
    public function delete(int|Model $modelOrModelId): bool
    {
        return DB::transaction(function () use ($modelOrModelId): bool {
            /** @var Subscriber $subscriber */
            $subscriber = $this->subscribers->findById($modelOrModelId);
            $this->subscribers->deleteBrowsers($subscriber);

            return $this->subscribers->deleteById($subscriber);
        });
    }

    public function subscribeEmail(string $email, string $locale, ?string $endpoint = null): void
    {
        $subscriber = $this->subscribers->firstOrCreateByEmail($email, $locale);
        $browserOwner = $endpoint === null ? null : $this->subscribers->findByEndpoint($endpoint);
        $newBrowserId = $browserOwner?->email === null ? $browserOwner?->id : null;
        $resendAfter = $subscriber->confirmation_sent_at?->addMinutes((int) config('modules.notifications.confirmation.resend_minutes'));

        if ($subscriber->email_confirmed_at !== null && $newBrowserId === null) {
            return;
        }

        if ($resendAfter === null || $resendAfter->isPast()) {
            $this->sendConfirmation($subscriber, $newBrowserId);
        }
    }

    public function subscribeBrowser(string $endpoint, array $keys, string $locale): void
    {
        DB::transaction(function () use ($endpoint, $keys, $locale): void {
            $subscriber = $this->subscribers->findByEndpoint($endpoint) ?? $this->subscribers->createForBrowser($locale);

            $this->subscribers->saveBrowser($subscriber, $endpoint, $keys);
        });
    }

    public function confirm(Subscriber $subscriber, ?int $anonymousId = null): void
    {
        DB::transaction(function () use ($subscriber, $anonymousId): void {
            $this->subscribers->update($subscriber, [
                'email_confirmed_at' => $subscriber->email_confirmed_at ?? now(),
                'unsubscribed_at' => null,
            ]);

            $anonymous = $anonymousId === null ? null : $this->find($anonymousId);

            if ($anonymous !== null && $anonymous->email === null && ! $anonymous->is($subscriber)) {
                $this->subscribers->moveBrowsers($anonymous, $subscriber);
                $this->subscribers->deleteById($anonymous);
            }
        });
    }

    /**
     * The confirmation and the browsers go too. The person can then start again on the site, on one channel or on both.
     */
    public function unsubscribe(Subscriber $subscriber): void
    {
        DB::transaction(function () use ($subscriber): void {
            $this->subscribers->deleteBrowsers($subscriber);
            $this->subscribers->update($subscriber, [
                'email_confirmed_at' => null,
                'unsubscribed_at' => $subscriber->unsubscribed_at ?? now(),
            ]);
        });
    }

    public function purge(): int
    {
        return DB::transaction(function (): int {
            $removed = $this->subscribers->removeUnconfirmedEmails(now()->subDays((int) config('modules.notifications.confirmation.expires_days')));
            $this->subscribers->deleteUnreachable();

            return $removed;
        });
    }

    private function sendConfirmation(Subscriber $subscriber, ?int $anonymousId = null): void
    {
        $this->subscribers->update($subscriber, ['confirmation_sent_at' => now()]);

        $subscriber->notify(new ConfirmSubscription($anonymousId));
    }
}
