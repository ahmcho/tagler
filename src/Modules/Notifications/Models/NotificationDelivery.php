<?php

namespace Tagler\Modules\Notifications\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tagler\Modules\Notifications\Enums\DeliveryStatusEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;

/**
 * One message to one subscriber on one channel.
 *
 * @property int $id
 * @property int $message_id
 * @property int|null $subscriber_id
 * @property NotificationChannelEnum $channel
 * @property DeliveryStatusEnum $status
 * @property string|null $error
 * @property CarbonInterface|null $queued_at
 * @property CarbonInterface|null $sent_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read NotificationMessage $message
 * @property-read Subscriber|null $subscriber
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NotificationDelivery newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NotificationDelivery newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|NotificationDelivery query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['message_id', 'subscriber_id', 'channel', 'status', 'error', 'queued_at', 'sent_at'])]
class NotificationDelivery extends Model
{
    /**
     * @return BelongsTo<NotificationMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(NotificationMessage::class, 'message_id');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannelEnum::class,
            'status' => DeliveryStatusEnum::class,
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}
