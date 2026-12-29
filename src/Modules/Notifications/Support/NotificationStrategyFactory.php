<?php

namespace Tagler\Modules\Notifications\Support;

use Tagler\Modules\Notifications\Contracts\NotificationStrategyContract;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Strategies\EmailStrategy;
use Tagler\Modules\Notifications\Strategies\PushStrategy;

/**
 * The one place that connects a channel to its code. A new channel needs an enum case, a strategy and a line here.
 */
final readonly class NotificationStrategyFactory
{
    public function make(NotificationChannelEnum $channel): NotificationStrategyContract
    {
        return app(match ($channel) {
            NotificationChannelEnum::Email => EmailStrategy::class,
            NotificationChannelEnum::Push => PushStrategy::class,
        });
    }
}
