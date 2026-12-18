<?php

namespace Tagler\Modules\Theme\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Theme\Support\ThemeManifest;

/**
 * The theme shown on its settings page.
 *
 * @property ThemeManifest $resource
 */
class ThemeDetailResource extends JsonResource
{
    public function __construct(ThemeManifest $resource, private readonly ?string $activeSlug = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->resource->slug,
            'name' => $this->resource->name,
            'version' => $this->resource->version,
            'description' => $this->resource->description,
            'author' => $this->resource->author,
            'active' => $this->activeSlug === $this->resource->slug,
        ];
    }
}
