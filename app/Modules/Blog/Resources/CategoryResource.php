<?php

namespace App\Modules\Blog\Resources;

use App\Modules\Blog\Models\Category;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Settings\Support\LocalDateFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin list row. Needs `translations` loaded and `posts_count` counted.
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $defaultLocale = LocaleEnum::default();

        return [
            'id' => $this->id,
            'name' => $this->translationFor($defaultLocale)?->name,
            'slug' => $this->translationFor($defaultLocale)?->slug,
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
