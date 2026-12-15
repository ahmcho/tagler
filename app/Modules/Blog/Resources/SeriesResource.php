<?php

namespace App\Modules\Blog\Resources;

use App\Modules\Blog\Models\Series;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Settings\Support\LocalDateFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin list row. Needs `translations` loaded and `posts_count` counted.
 *
 * @mixin Series
 */
class SeriesResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translationFor(LocaleEnum::default())?->title,
            'locales' => $this->availableLocales(),
            'posts_count' => $this->posts_count,
            'updated_at' => $this->updated_at ? LocalDateFormatter::dateTime($this->updated_at) : null,
            'can' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
