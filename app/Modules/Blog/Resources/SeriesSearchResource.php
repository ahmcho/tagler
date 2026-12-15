<?php

namespace App\Modules\Blog\Resources;

use App\Modules\Blog\Models\Series;
use App\Modules\Pages\Enums\LocaleEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
