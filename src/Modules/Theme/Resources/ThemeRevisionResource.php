<?php

namespace Tagler\Modules\Theme\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Theme\Models\ThemeRevision;

/**
 * One saved revision of a theme.
 *
 * @mixin ThemeRevision
 */
class ThemeRevisionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'version' => (string) $this->getAttribute('version'),
            'user' => $this->user?->name,
            'created_at' => $this->created_at->format('Y-m-d H:i'),
        ];
    }
}
