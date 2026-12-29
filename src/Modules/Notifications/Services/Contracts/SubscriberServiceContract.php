<?php

namespace Tagler\Modules\Notifications\Services\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;
use Tagler\Modules\Notifications\Models\Subscriber;

interface SubscriberServiceContract extends BaseCrudServiceContract
{
    public function find(int $id): ?Subscriber;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Subscriber>
     */
    public function findMany(array $ids): Collection;

    /**
     * Active subscribers that match the text, for a select.
     *
     * @return LengthAwarePaginator<int, Subscriber>
     */
    public function search(string $term): LengthAwarePaginator;

    /**
     * Adds a contact for an admin, and asks its owner to confirm the email address.
     *
     * @param  array<string, mixed>  $payload  Validated input: email, name and locale
     */
    public function create(array $payload): Model;

    /**
     * A new email address must be confirmed again.
     *
     * @param  array<string, mixed>  $payload  Validated input: email, name and locale
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * Asks the owner of the address to confirm it, unless that is done or a confirmation email went out a short time
     * ago. With the endpoint of a browser, the confirmation also adds that browser to the subscriber.
     */
    public function subscribeEmail(string $email, string $locale, ?string $endpoint = null): void;

    /**
     * A browser needs no confirmation, because the person permitted the notifications in it.
     *
     * @param  array{p256dh: string, auth: string}  $keys
     */
    public function subscribeBrowser(string $endpoint, array $keys, string $locale): void;

    /**
     * Starts the email messages. With a browser id, that anonymous subscriber becomes part of this one.
     */
    public function confirm(Subscriber $subscriber, ?int $anonymousId = null): void;

    /**
     * Stops email and push. The row stays, so nobody adds the person again by mistake.
     */
    public function unsubscribe(Subscriber $subscriber): void;

    /**
     * Removes the addresses that nobody confirmed in time, and the subscribers that no message can reach.
     */
    public function purge(): int;
}
