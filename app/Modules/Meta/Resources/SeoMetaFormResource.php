<?php

namespace App\Modules\Meta\Resources;

use App\Modules\Media\Models\Media;
use App\Modules\Meta\Models\SeoMeta;
use App\Modules\Meta\Rules\SocialImageRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The stored meta of one locale, as the form edits it. Null means automatic. Images are media uuids. An image that
 * can no longer be shared (trashed, private) is sent as null, so a save does not fail on a field the user did not
 * touch. The resource may wrap null when the locale has no stored meta.
 *
 * @property SeoMeta|null $resource
 */
class SeoMetaFormResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $meta = $this->resource;

        return [
            'seo_title' => $meta?->seo_title,
            'seo_description' => $meta?->seo_description,
            'og_title' => $meta?->og_title,
            'og_description' => $meta?->og_description,
            'og_image' => $this->imageUuid($meta?->ogImage),
            'og_image_alt' => $meta?->og_image_alt,
            'twitter_image' => $this->imageUuid($meta?->twitterImage),
            'twitter_title' => $meta?->twitter_title,
            'twitter_description' => $meta?->twitter_description,
            'twitter_card' => $meta?->twitter_card?->value,
            'keywords' => $meta?->keywords,
            'canonical_url' => $meta?->canonical_url,
            'noindex' => $meta->noindex ?? false,
            'nofollow' => $meta->nofollow ?? false,
        ];
    }

    private function imageUuid(?Media $media): ?string
    {
        return SocialImageRule::accepts($media) ? $media?->uuid : null;
    }
}
