<?php

namespace Tagler\Modules\Pages\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Pages\Models\PageRevision;

/**
 * One saved revision in the page revision picker.
 *
 * @mixin PageRevision
 */
class PageRevisionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => $this->created_at->format('Y-m-d H:i'),
            'user' => $this->user?->name,
        ];
    }
}
