<?php

namespace Tagler\Modules\Notifications\Enums;

/**
 * The ways to reach a subscriber. `NotificationStrategyFactory` gives the code for each one.
 */
enum NotificationChannelEnum: string
{
    case Email = 'email';
    case Push = 'push';
}
