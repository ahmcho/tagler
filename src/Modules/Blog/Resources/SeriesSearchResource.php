<?php

namespace Tagler\Modules\Blog\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/**
 * Needs `translations` loaded.
 *
 * @mixin Series
 */
class SeriesSearchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->translationFor(LocaleEnum::default())?->title ?? '#'.$this->id];
    }
}
