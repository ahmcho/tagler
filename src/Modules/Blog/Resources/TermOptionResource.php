<?php

namespace Tagler\Modules\Blog\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/**
 * A picked category or tag in the post form, named in the default locale.
 *
 * @property Category|Tag $resource
 */
class TermOptionResource extends JsonResource
{
    /**
     * @return array{value: int, label: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => $this->resource->id,
            'label' => $this->resource->translationFor(LocaleEnum::default())->name ?? '#'.$this->resource->id,
        ];
    }
}
