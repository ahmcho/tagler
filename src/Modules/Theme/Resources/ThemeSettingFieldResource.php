<?php

namespace Tagler\Modules\Theme\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One setting field that a theme declares in its manifest.
 *
 * @property array{type: string, label: string, default: mixed, options: array<string, string>} $resource
 */
class ThemeSettingFieldResource extends JsonResource
{
    /**
     * @param  array{type: string, label: string, default: mixed, options: array<string, string>}  $resource
     */
    public function __construct(array $resource, private readonly string $key)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'type' => $this->resource['type'],
            'label' => $this->resource['label'],
            'default' => $this->resource['default'],
            'options' => collect($this->resource['options'])
                ->map(fn (string $value, string $option): array => ['value' => $option, 'label' => $option])
                ->values()
                ->all(),
        ];
    }
}
