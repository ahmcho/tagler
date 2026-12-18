<?php

namespace Tagler\Modules\Pages\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Translation\Support\LocalizedRecord;

/**
 * What a visitor may see for one locale. The owner page needs its translations loaded, to read the alternates.
 *
 * @mixin LocalizedRecord
 *
 * @property-read Page $owner
 */
class PublicPageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $seo = app(SeoMetaResolver::class)->resolve($this->owner, $this->locale);
        $canonicalUrl = Arr::pull($seo, 'canonical_url');

        return [
            'locale' => $this->locale,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'path' => $this->path,
            'layout' => $this->owner->layout,
            'seo' => $seo,
            'canonical_url' => $canonicalUrl,
            'alternates' => $this->alternates(),
            'og_locale' => $this->ogLocale(),
        ];
    }

    /**
     * The Open Graph locale for a locale code, for example en_GB. Also used for the not-found page.
     */
    public static function ogLocaleFor(string $locale): string
    {
        $country = config("modules.pages.locale_countries.{$locale}");

        return is_string($country) ? "{$locale}_{$country}" : $locale;
    }

    /**
     * The Open Graph locale, language and territory, for example en_GB. The territory comes from the locale country config.
     */
    private function ogLocale(): string
    {
        return self::ogLocaleFor($this->locale);
    }

    /**
     * The hreflang links of the page: one per translation, plus `x-default` for the default-locale translation. Empty
     * when the page has only one translation, because a page alone in its language has no alternates.
     *
     * @return list<array{hreflang: string, url: string}>
     */
    private function alternates(): array
    {
        $locales = $this->owner->availableLocales();

        if (count($locales) < 2) {
            return [];
        }

        sort($locales);

        $alternates = array_map(fn (string $locale): array => [
            'hreflang' => $locale,
            'url' => (string) $this->owner->absoluteUrl($locale),
        ], $locales);

        if (in_array(LocaleEnum::default(), $locales, true)) {
            $alternates[] = ['hreflang' => 'x-default', 'url' => (string) $this->owner->absoluteUrl(LocaleEnum::default())];
        }

        return $alternates;
    }
}
