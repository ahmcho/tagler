<?php

namespace Tagler\Modules\Blog\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * Admin list row. The title comes from the default locale. Needs `translations`, `author` and `series.translations` loaded.
 *
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $defaultLocale = LocaleEnum::default();

        return [
            'id' => $this->id,
            'title' => $this->translationFor($defaultLocale)?->title,
            'public_url' => $this->publicUrl($defaultLocale),
            'status' => $this->status,
            'is_live' => $this->isLive(LocalDateFormatter::now()),
            'locales' => $this->availableLocales(),
            'author' => $this->author?->name,
            'series' => $this->series?->translationFor($defaultLocale)?->title,
            'series_position' => $this->series_position,
            'view_count' => $this->view_count,
            'publish_date' => $this->publish_date ? LocalDateFormatter::dateTime($this->publishAt()) : null,
            'updated_at' => $this->updated_at ? LocalDateFormatter::dateTime($this->updated_at) : null,
            'can' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
                'publish' => $request->user()?->can('publish', $this->resource) ?? false,
            ],
        ];
    }
}
