<?php

namespace Tagler\Modules\Meta\Services;

use Illuminate\Database\Eloquent\Model;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\MediaUrlService;
use Tagler\Modules\Meta\Contracts\SeoMetableContract;
use Tagler\Modules\Meta\Enums\TwitterCardEnum;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Settings\Enums\ImagePreviewEnum;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;

/**
 * The only place with the meta fallback rules. A stored value wins. Otherwise the automatic value comes from the
 * content, then from the settings. The automatic values are never stored.
 */
class SeoMetaResolver
{
    /** The length of an automatic description, cut at a word end. */
    public const int DESCRIPTION_LENGTH = 160;

    /**
     * Tags that end a block of text. They become a space, so the words on both sides do not run together.
     */
    private const string BLOCK_TAGS = '/<\/?(?:address|article|aside|blockquote|br|dd|div|dl|dt|figcaption|figure|footer|h[1-6]|header|hr|img|li|ol|p|pre|section|table|td|th|tr|ul)\b[^>]*>/i';

    public function __construct(
        private readonly SettingServiceContract $settings,
        private readonly MediaRepositoryContract $mediaRepository,
        private readonly MediaUrlService $mediaUrls,
    ) {}

    /**
     * The final head values of one owner and locale. The owner's `seoMeta` relation and its images should be loaded.
     *
     * @return array{title: string, description: string|null, keywords: string|null, robots: string, canonical_url: string|null, og_type: string, og_title: string, og_description: string|null, og_image: array{url: string, alt: string, width: int|null, height: int|null}|null, twitter_card: string, twitter_title: string, twitter_description: string|null, twitter_image: string|null, twitter_site: string|null, site_name: string, verification: array<string, string>}
     */
    public function resolve(SeoMetableContract&Model $owner, string $locale): array
    {
        /** @var SeoMeta|null $stored */
        $stored = $owner->seoMetaFor($locale);

        $contentTitle = $owner->seoContentTitle($locale) ?? '';
        $title = $stored->seo_title ?? $contentTitle.$this->titleSuffix($owner, $contentTitle);
        $description = $stored->seo_description ?? $this->plainText($owner->seoDescriptionSource($locale));
        $ogTitle = $stored->og_title ?? $stored->seo_title ?? $contentTitle;
        $ogDescription = $stored->og_description ?? $description;
        $ogImage = $this->usable($stored?->ogImage) ?? $this->automaticImage($owner);
        $twitterImage = $this->usable($stored?->twitterImage) ?? $ogImage;

        return [
            ...$this->siteValues(),
            'title' => $title,
            'description' => $description,
            'keywords' => $stored?->keywords,
            'robots' => $this->robots($stored),
            'canonical_url' => $stored->canonical_url ?? $owner->seoUrl($locale),
            'og_type' => $owner->seoOgType(),
            'og_title' => $ogTitle,
            'og_description' => $ogDescription,
            'og_image' => $ogImage === null ? null : [
                'url' => $this->imageUrl($ogImage),
                'alt' => $stored->og_image_alt ?? (filled($ogImage->alt_text) ? $ogImage->alt_text : $ogTitle),
                'width' => isset($ogImage->metadata['width']) ? (int) $ogImage->metadata['width'] : null,
                'height' => isset($ogImage->metadata['height']) ? (int) $ogImage->metadata['height'] : null,
            ],
            'twitter_card' => ($stored?->twitter_card ?? $this->automaticCard($twitterImage))->value,
            'twitter_title' => $stored->twitter_title ?? $ogTitle,
            'twitter_description' => $stored->twitter_description ?? $ogDescription,
            'twitter_image' => $twitterImage === null ? null : $this->imageUrl($twitterImage),
        ];
    }

    /**
     * The values the form shows for automatic fields. A new owner (null) has no content yet, so only the
     * settings-based image is known. The form computes the text values live from the title and body.
     *
     * @return array{seo_title: string, seo_description: string, og_title: string, og_description: string, og_image: array{id: string, url: string|null, alt: string|null, source: string}|null, canonical_url: string, title_suffix: string}
     */
    public function automatic((SeoMetableContract&Model)|null $owner, string $locale): array
    {
        $title = $owner?->seoContentTitle($locale) ?? '';
        $description = $this->plainText($owner?->seoDescriptionSource($locale)) ?? '';
        $featured = $this->usable($owner?->seoFeaturedImage());
        $image = $featured ?? $this->defaultImage();

        $suffix = $this->titleSuffix($owner, 'title');

        return [
            'seo_title' => $title === '' ? '' : $title.$suffix,
            'seo_description' => $description,
            'og_title' => $title,
            'og_description' => $description,
            'og_image' => $image === null ? null : [
                'id' => $image->uuid,
                'url' => $this->mediaUrls->conversionUrl($image, 'thumbnail') ?? $this->imageUrl($image),
                'alt' => $image->alt_text,
                'source' => $featured !== null ? 'featured' : 'default',
            ],
            'canonical_url' => $owner?->seoUrl($locale) ?? '',
            'title_suffix' => $suffix,
        ];
    }

    /**
     * Head values for a response with no owner, such as the not-found page or a theme preview.
     *
     * @return array{title: string, description: null, keywords: null, robots: null, canonical_url: null, og_type: string, og_title: string, og_description: null, og_image: null, twitter_card: string, twitter_title: string, twitter_description: null, twitter_image: null, twitter_site: string|null, site_name: string, verification: array<string, string>}
     */
    public function fallback(string $title): array
    {
        return [
            ...$this->siteValues(),
            'title' => $title.$this->titleSuffix(null, $title),
            'description' => null,
            'keywords' => null,
            'robots' => null,
            'canonical_url' => null,
            'og_type' => 'website',
            'og_title' => $title,
            'og_description' => null,
            'og_image' => null,
            'twitter_card' => TwitterCardEnum::Summary->value,
            'twitter_title' => $title,
            'twitter_description' => null,
            'twitter_image' => null,
        ];
    }

    /**
     * HTML as plain text, cut to about `$limit` characters at a word end with an ellipsis. Null when there is no
     * text. `resources/js/modules/meta/lib/automatic-meta.ts` repeats these rules; both read the same test cases.
     */
    public function plainText(?string $html, int $limit = self::DESCRIPTION_LENGTH): ?string
    {
        $text = html_entity_decode(strip_tags((string) preg_replace(self::BLOCK_TAGS, ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));

        if ($text === '') {
            return null;
        }

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $lastSpace = mb_strrpos($cut, ' ');

        if ($lastSpace !== false && $lastSpace > 0) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return preg_replace('/[\s,.;:!?\-–—]+$/u', '', $cut).'…';
    }

    /**
     * The default Open Graph image from the settings, when it can be shared.
     */
    public function defaultImage(): ?Media
    {
        $uuid = $this->settings->string(SettingKeyEnum::DefaultOgImage);

        return $uuid === '' ? null : $this->usable($this->mediaRepository->findByUuid($uuid));
    }

    /**
     * @return array{site_name: string, twitter_site: string|null, verification: array<string, string>}
     */
    private function siteValues(): array
    {
        $handle = ltrim($this->settings->string(SettingKeyEnum::TwitterSite), '@');

        return [
            'site_name' => $this->settings->string(SettingKeyEnum::AppName),
            'twitter_site' => $handle === '' ? null : '@'.$handle,
            'verification' => array_filter([
                'google-site-verification' => $this->settings->string(SettingKeyEnum::GoogleVerification),
                'msvalidate.01' => $this->settings->string(SettingKeyEnum::BingVerification),
                'yandex-verification' => $this->settings->string(SettingKeyEnum::YandexVerification),
            ], filled(...)),
        ];
    }

    /**
     * " | Site name" after an automatic search title. Empty when the separator setting is empty, the title is empty
     * or the owner is the homepage.
     */
    private function titleSuffix(?SeoMetableContract $owner, string $title): string
    {
        $separator = trim($this->settings->string(SettingKeyEnum::TitleSeparator));
        $siteName = $this->settings->string(SettingKeyEnum::AppName);

        if ($separator === '' || $siteName === '' || trim($title) === '' || $owner?->seoIsHomepage()) {
            return '';
        }

        return " {$separator} {$siteName}";
    }

    /**
     * A large image card when there is an image to show. `automatic-meta.ts` repeats this rule for the form.
     */
    private function automaticCard(?Media $twitterImage): TwitterCardEnum
    {
        return $twitterImage === null ? TwitterCardEnum::Summary : TwitterCardEnum::SummaryLargeImage;
    }

    private function automaticImage(SeoMetableContract $owner): ?Media
    {
        return $this->usable($owner->seoFeaturedImage()) ?? $this->defaultImage();
    }

    /**
     * Trashed, private, SVG or too large media counts as no image.
     */
    private function usable(?Media $media): ?Media
    {
        return SocialImageRule::accepts($media) ? $media : null;
    }

    private function imageUrl(Media $media): string
    {
        return (string) $this->mediaUrls->appPublicUrl($media);
    }

    /**
     * The image preview size matters only on an indexed page.
     */
    private function robots(?SeoMeta $stored): string
    {
        $preview = $this->settings->string(SettingKeyEnum::MaxImagePreview, ImagePreviewEnum::Large->value);

        $directives = array_keys(array_filter([
            'noindex' => $stored?->noindex,
            'nofollow' => $stored?->nofollow,
            "max-image-preview:{$preview}" => ! $stored?->noindex,
        ]));

        return implode(', ', $directives);
    }
}
