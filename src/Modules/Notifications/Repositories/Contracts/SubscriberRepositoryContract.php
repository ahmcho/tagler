<?php

namespace Tagler\Modules\Notifications\Repositories\Contracts;

use Carbon\CarbonInterface;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Notifications\Models\Subscriber;

interface SubscriberRepositoryContract extends EloquentRepositoryContract
{
    /**
     * A new address starts as not confirmed, with the public form as its source.
     */
    public function firstOrCreateByEmail(string $email, string $locale): Subscriber;

    /**
     * A subscriber without an email address.
     */
    public function createForBrowser(string $locale): Subscriber;

    public function findByEndpoint(string $endpoint): ?Subscriber;

    /**
     * @param  array{p256dh: string, auth: string}  $keys
     */
    public function saveBrowser(Subscriber $subscriber, string $endpoint, array $keys): void;

    /**
     * Moves every browser of one subscriber to another one.
     */
    public function moveBrowsers(Subscriber $from, Subscriber $to): void;

    public function deleteBrowsers(Subscriber $subscriber): void;

    /**
     * Removes the email addresses that nobody confirmed since the given moment. A subscriber with a browser stays
     * without the address. Returns the number of removed addresses.
     */
    public function removeUnconfirmedEmails(CarbonInterface $sentBefore): int;

    /**
     * Deletes the subscribers without an email address and without a browser. No message can reach them.
     */
    public function deleteUnreachable(): int;
}
