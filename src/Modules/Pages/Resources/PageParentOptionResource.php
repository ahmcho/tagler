<?php

namespace Tagler\Modules\Pages\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Models\Page;

/**
 * A page that can be chosen as a parent, named by its default-locale title.
 *
 * @mixin Page
 */
class PageParentOptionResource extends JsonResource
{
    /**
     * @return array{id: int, title: string, path: string}
     */
    public function toArray(Request $request): array
    {
        $translation = $this->translationFor(LocaleEnum::default());

        return [
            'id' => $this->id,
            'title' => $translation->title ?? '#'.$this->id,
            'path' => $translation->path ?? '',
        ];
    }
}
