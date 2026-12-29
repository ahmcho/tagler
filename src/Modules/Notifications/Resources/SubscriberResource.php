<?php

namespace Tagler\Modules\Notifications\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * Admin list row and form model. Needs `push_subscriptions` counted.
 *
 * @mixin Subscriber
 */
class SubscriberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'locale' => $this->locale,
            'source' => $this->source,
            'status' => $this->status(),
            'email_confirmed' => $this->email_confirmed_at !== null,
            'browsers_count' => $this->push_subscriptions_count,
            'created_at' => $this->created_at ? LocalDateFormatter::dateTime($this->created_at) : null,
            'can' => [
                'update' => auth()->user()?->can('update', $this->resource) ?? false,
                'delete' => auth()->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
