<?php

namespace Tagler\Modules\Meta\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;

/**
 * A media uuid that can be shared as an Open Graph or X image. The file must exist and not be trashed, be public
 * (private files get signed links that expire), be an image other than SVG (X does not show SVG) and be under 5 MB.
 */
class SocialImageRule implements ValidationRule
{
    public const int MAX_BYTES = 5 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $media = is_string($value) && Str::isUuid($value) ? app(MediaRepositoryContract::class)->findByUuid($value) : null;
        $problem = self::problem($media);

        if ($problem !== null) {
            $fail(__("meta.validation.{$problem}"));
        }
    }

    /**
     * Why the media cannot be shared, as a `meta.validation.*` key, or null when it can.
     */
    public static function problem(?Media $media): ?string
    {
        return match (true) {
            $media === null, $media->trashed() => 'image_missing',
            $media->visibility !== MediaVisibilityEnum::Public => 'image_not_public',
            ! str_starts_with($media->mime_type, 'image/'), str_starts_with($media->mime_type, 'image/svg') => 'image_type',
            $media->size >= self::MAX_BYTES => 'image_too_large',
            default => null,
        };
    }

    public static function accepts(?Media $media): bool
    {
        return self::problem($media) === null;
    }
}
