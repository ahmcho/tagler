<?php

namespace Tagler\Modules\Notifications\Services\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Requests\RequestParser;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;
use Tagler\Modules\Notifications\Exceptions\NotificationStatusException;
use Tagler\Modules\Notifications\Models\NotificationDelivery;
use Tagler\Modules\Notifications\Models\NotificationMessage;

/**
 * Each change of the status throws `NotificationStatusException` when the present status does not permit it.
 */
interface NotificationMessageServiceContract extends BaseCrudServiceContract
{
    /**
     * @param  array<string, mixed>  $payload  Validated input
     */
    public function create(array $payload): Model;

    /**
     * @param  array<string, mixed>  $payload  Validated input
     *
     * @throws NotificationStatusException
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * Starts the send. The recipients are the subscribers of this moment.
     *
     * @throws NotificationStatusException also when there is no recipient
     */
    public function send(NotificationMessage $message): void;

    /**
     * @throws NotificationStatusException
     */
    public function schedule(NotificationMessage $message, CarbonInterface $at): void;

    /**
     * Returns a scheduled message to draft.
     *
     * @throws NotificationStatusException
     */
    public function unschedule(NotificationMessage $message): void;

    /**
     * Stops a send. The messages that went out stay out.
     *
     * @throws NotificationStatusException
     */
    public function cancel(NotificationMessage $message): void;

    /**
     * Sends again only to the subscribers with a failure.
     *
     * @throws NotificationStatusException
     */
    public function retryFailed(NotificationMessage $message): void;

    /**
     * A new draft with the same content.
     */
    public function duplicate(NotificationMessage $message): NotificationMessage;

    /**
     * Sends the email only to the signed-in user.
     */
    public function sendTest(NotificationMessage $message): void;

    /**
     * @return array<string, int> Channel => number of subscribers that a send reaches now
     */
    public function recipientCounts(NotificationMessage $message): array;

    /**
     * @return array<string, array<string, int>> Channel => status => number of deliveries
     */
    public function totals(NotificationMessage $message): array;

    /**
     * @return LengthAwarePaginator<int, NotificationDelivery>
     */
    public function deliveries(NotificationMessage $message, RequestParser $requestParser): LengthAwarePaginator;
}
