<?php

namespace Tagler\Modules\Notifications\Enums;

/**
 * Waiting: not in the queue yet, because the limits of the channel apply. Queued: a worker sends it.
 */
enum DeliveryStatusEnum: string
{
    case Waiting = 'waiting';
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
