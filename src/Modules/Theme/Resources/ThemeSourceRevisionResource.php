<?php

namespace Tagler\Modules\Theme\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;

/**
 * One saved revision of a theme source.
 *
 * @mixin ThemeSourceRevision
 */
class ThemeSourceRevisionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->user?->name,
            'created_at' => $this->created_at->format('Y-m-d H:i'),
        ];
    }
}
