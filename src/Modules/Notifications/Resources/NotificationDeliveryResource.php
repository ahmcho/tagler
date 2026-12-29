<?php

namespace Tagler\Modules\Notifications\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Notifications\Models\NotificationDelivery;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * One row of the delivery list. Needs the subscriber loaded.
 *
 * @mixin NotificationDelivery
 */
class NotificationDeliveryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subscriber_id' => $this->subscriber_id,
            'email' => $this->subscriber?->email,
            'channel' => $this->channel,
            'status' => $this->status,
            'error' => $this->error,
            'sent_at' => $this->sent_at ? LocalDateFormatter::dateTime($this->sent_at) : null,
        ];
    }
}
