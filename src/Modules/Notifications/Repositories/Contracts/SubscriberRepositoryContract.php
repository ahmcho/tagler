<?php

namespace Tagler\Modules\Notifications\Repositories\Contracts;

use Carbon\CarbonInterface;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Notifications\Models\Subscriber;

interface SubscriberRepositoryContract extends EloquentRepositoryContract
{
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
