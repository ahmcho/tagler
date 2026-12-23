<?php

namespace Tagler\Modules\Blog\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Blog\Models\Category;

/**
 * Named with its full path. Needs `translations` and `ancestors.translations` loaded.
 *
 * @mixin Category
 */
class CategorySearchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->pathName()];
    }
}
