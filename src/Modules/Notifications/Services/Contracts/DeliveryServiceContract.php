<?php

namespace Tagler\Modules\Notifications\Services\Contracts;

use Tagler\Modules\Notifications\Models\NotificationDelivery;

/**
 * Moves the messages through the queue. The command calls `run()` or `stop()` each minute, and each job reports back.
 */
interface DeliveryServiceContract
{
    /**
     * Starts the due messages, gives waiting deliveries to the queue within the limits, and closes finished messages.
     *
     * @return int The number of deliveries that went to the queue
     */
    public function run(): int;

    /**
     * For a module that is off: cancels every send, and returns the late scheduled messages to draft. Thus nothing
     * old goes out when somebody switches the module on again.
     */
    public function stop(): void;

    /**
     * Checks again just before the send. A delivery that may not go out any more is cancelled here.
     */
    public function mayStillSend(NotificationDelivery $delivery): bool;

    /**
     * Keeps the result of a delivery. Without an error it is sent.
     */
    public function finish(NotificationDelivery $delivery, ?string $error): void;
}
