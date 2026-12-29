<?php

namespace Tagler\Modules\Notifications\Enums;

enum NotificationStatusEnum: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Sending = 'sending';
    case Sent = 'sent';
    case Cancelled = 'cancelled';

    /**
     * The text is locked after the send starts, so everybody gets the same message.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Scheduled;
    }
}
