<?php

namespace Tagler\Modules\Media\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Services\MediaUrlService;
use Tagler\Modules\Settings\Enums\AllowedMimeTypesEnum;

/**
 * Never exposes the disk or the physical path.
 *
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'mime_icon' => AllowedMimeTypesEnum::tryFrom($this->mime_type)?->icon() ?? 'file',
            'extension' => $this->extension,
            'size' => $this->size,
            'category' => $this->category->value,
            'title' => $this->title,
            'alt_text' => $this->alt_text,
            'description' => $this->description,
            'folder_id' => $this->folder_id,
            'visibility' => $this->visibility->value,
            'link_ttl_minutes' => $this->link_ttl_minutes,
            'processing_status' => $this->processing_status->value,
            'processing_color' => $this->processing_status->color(),
            'processing_error' => $this->processing_error,
            'dimensions' => $this->when(
                isset($this->metadata['width'], $this->metadata['height']),
                fn (): array => ['width' => $this->metadata['width'], 'height' => $this->metadata['height']],
            ),
            'url' => app(MediaUrlService::class)->publicUrl($this->resource),
            'download_url' => route('media.files.download', ['file' => $this->uuid]),
            'thumbnail_url' => app(MediaUrlService::class)->conversionUrl($this->resource, 'thumbnail'),
            'uploaded_by' => $this->whenLoaded('uploader', fn (): ?array => $this->uploader
                ? ['id' => $this->uploader->id, 'name' => $this->uploader->name]
                : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
