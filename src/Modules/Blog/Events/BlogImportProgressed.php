<?php

namespace Tagler\Modules\Blog\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * The state of a run, for the user who started it. It is sent at once and not through the queue, because a queued
 * job would wait for the transaction of the import.
 */
class BlogImportProgressed implements ShouldBroadcastNow
{
    /**
     * @param  array<string, mixed>  $state  the public state of `BlogImportState`
     */
    public function __construct(
        private readonly int $userId,
        public readonly array $state,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('blog-import.'.$this->userId);
    }

    public function broadcastAs(): string
    {
        return 'progressed';
    }
}
