<?php

namespace Tagler\Modules\Notifications\Enums;

/**
 * Not stored. `Subscriber::status()` reads it from the dates and the browsers of the subscriber.
 */
enum SubscriberStatusEnum: string
{
    case Active = 'active';
    case Unconfirmed = 'unconfirmed';
    case Unsubscribed = 'unsubscribed';
}
