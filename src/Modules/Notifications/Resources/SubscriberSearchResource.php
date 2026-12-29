<?php

namespace Tagler\Modules\Notifications\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Notifications\Models\Subscriber;

/**
 * One option of the recipient select.
 *
 * @mixin Subscriber
 */
class SubscriberSearchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label(),
        ];
    }
}
