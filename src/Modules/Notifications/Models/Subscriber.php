<?php

namespace Tagler\Modules\Notifications\Models;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\RoutesNotifications as HasNotificationRoutes;
use NotificationChannels\WebPush\HasPushSubscriptions;
use NotificationChannels\WebPush\PushSubscription;
use Tagler\Modules\Notifications\Database\Factories\SubscriberFactory;
use Tagler\Modules\Notifications\Enums\SubscriberSourceEnum;
use Tagler\Modules\Notifications\Enums\SubscriberStatusEnum;

/**
 * A person or a browser that gets the messages of the site. It is a contact, not an account. There is no activity log,
 * because the email address must be gone after a delete.
 *
 * @property int $id
 * @property string|null $email
 * @property string|null $name
 * @property string $locale
 * @property SubscriberSourceEnum $source
 * @property CarbonInterface|null $confirmation_sent_at
 * @property CarbonInterface|null $email_confirmed_at
 * @property CarbonInterface|null $unsubscribed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, PushSubscription> $pushSubscriptions
 * @property-read int|null $push_subscriptions_count
 *
 * @method static \Tagler\Modules\Notifications\Database\Factories\SubscriberFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Subscriber newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Subscriber newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Subscriber query()
 *
 * @mixin \Eloquent
 */
#[Table(name: 'notification_subscribers')]
#[Fillable(['email', 'name', 'locale', 'source', 'confirmation_sent_at', 'email_confirmed_at', 'unsubscribed_at'])]
#[UseFactory(SubscriberFactory::class)]
class Subscriber extends Model implements HasLocalePreference
{
    /** @use HasFactory<SubscriberFactory> */
    use HasFactory, HasNotificationRoutes, HasPushSubscriptions;

    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /**
     * How the admin pages name the subscriber.
     */
    public function label(): string
    {
        return $this->email ?? __('translations.subscribers.anonymous')." #{$this->id}";
    }

    /**
     * Reads `push_subscriptions_count` when the query counted it.
     */
    public function status(): SubscriberStatusEnum
    {
        return match (true) {
            $this->unsubscribed_at !== null => SubscriberStatusEnum::Unsubscribed,
            $this->email_confirmed_at !== null, $this->hasBrowser() => SubscriberStatusEnum::Active,
            default => SubscriberStatusEnum::Unconfirmed,
        };
    }

    public function hasBrowser(): bool
    {
        return ($this->push_subscriptions_count ?? $this->pushSubscriptions()->count()) > 0;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => SubscriberSourceEnum::class,
            'confirmation_sent_at' => 'datetime',
            'email_confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }
}
