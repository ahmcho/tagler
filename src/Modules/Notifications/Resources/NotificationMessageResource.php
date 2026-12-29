<?php

namespace Tagler\Modules\Notifications\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * Admin list row. The details page adds the content.
 *
 * @mixin NotificationMessage
 */
class NotificationMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = auth()->user();
        $canSend = $user?->can('send', $this->resource) ?? false;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'channels' => $this->channels->all(),
            'audience' => $this->audience,
            'status' => $this->status,
            'scheduled_at' => $this->scheduled_at ? LocalDateFormatter::dateTime($this->scheduled_at) : null,
            'started_at' => $this->started_at ? LocalDateFormatter::dateTime($this->started_at) : null,
            'finished_at' => $this->finished_at ? LocalDateFormatter::dateTime($this->finished_at) : null,
            'created_at' => $this->created_at ? LocalDateFormatter::dateTime($this->created_at) : null,
            'deliveries_count' => $this->deliveries_count ?? 0,
            'sent_count' => $this->sent_count ?? 0,
            'failed_count' => $this->failed_count ?? 0,
            'can' => [
                'update' => $user?->can('update', $this->resource) ?? false,
                'delete' => $user?->can('delete', $this->resource) ?? false,
                'send' => $canSend && $this->status->isEditable(),
                'test' => $canSend,
                'unschedule' => $canSend && $this->status === NotificationStatusEnum::Scheduled,
                'cancel' => $canSend && $this->status === NotificationStatusEnum::Sending,
                'retry' => $canSend && ($this->failed_count ?? 0) > 0
                    && in_array($this->status, [NotificationStatusEnum::Sending, NotificationStatusEnum::Sent], true),
            ],
        ];
    }
}
