<?php

namespace Tagler\Modules\Transfer\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * The state of the current run. It is sent at once and not through the queue, because the queue would wait for the
 * transaction of the import.
 */
class TransferProgressed implements ShouldBroadcastNow
{
    /**
     * @param  array<string, mixed>  $run
     */
    public function __construct(public readonly array $run) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('transfer');
    }

    public function broadcastAs(): string
    {
        return 'progressed';
    }
}
