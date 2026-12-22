<?php

namespace Tagler\Modules\Dashboard\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/**
 * One row of the "top posts" graph. Needs `translations` loaded.
 *
 * @mixin Post
 */
class TopPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translationFor(LocaleEnum::default())?->title,
            'view_count' => $this->view_count,
        ];
    }
}
