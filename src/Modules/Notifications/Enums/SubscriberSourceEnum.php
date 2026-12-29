<?php

namespace Tagler\Modules\Notifications\Enums;

/**
 * How a subscriber came to the list.
 */
enum SubscriberSourceEnum: string
{
    case Form = 'form';
    case Browser = 'browser';
    case Admin = 'admin';
}
