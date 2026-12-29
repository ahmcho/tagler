<?php

namespace Tagler\Modules\Notifications\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Notifications\Database\Factories\NotificationMessageFactory;
use Tagler\Modules\Notifications\Enums\NotificationAudienceEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;

/**
 * One message that an admin sends to subscribers.
 *
 * @property int $id
 * @property string $title
 * @property string|null $body
 * @property BodyFormatEnum $body_format
 * @property string|null $push_text
 * @property string|null $url
 * @property string|null $image
 * @property Collection<int, NotificationChannelEnum> $channels
 * @property NotificationAudienceEnum $audience
 * @property list<int>|null $subscriber_ids
 * @property NotificationStatusEnum $status
 * @property CarbonInterface|null $scheduled_at
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $finished_at
 * @property int|null $created_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read User|null $author
 * @property-read int|null $deliveries_count
 * @property-read int|null $sent_count
 * @property-read int|null $failed_count
 *
 * @method static \Tagler\Modules\Notifications\Database\Factories\NotificationMessageFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NotificationMessage newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NotificationMessage newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NotificationMessage query()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'title', 'body', 'body_format', 'push_text', 'url', 'image', 'channels', 'audience', 'subscriber_ids',
    'status', 'scheduled_at', 'started_at', 'finished_at', 'created_by',
])]
#[UseFactory(NotificationMessageFactory::class)]
class NotificationMessage extends Model
{
    /** @use HasFactory<NotificationMessageFactory> */
    use HasActivityLogs, HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<NotificationDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(NotificationDelivery::class, 'message_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'body_format' => BodyFormatEnum::class,
            'channels' => AsEnumCollection::of(NotificationChannelEnum::class),
            'audience' => NotificationAudienceEnum::class,
            'subscriber_ids' => 'array',
            'status' => NotificationStatusEnum::class,
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
