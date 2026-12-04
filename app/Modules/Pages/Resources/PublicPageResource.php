<?php

namespace App\Modules\Pages\Resources;

use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Pages\Models\PageTranslation;
use App\Modules\Pages\Support\PagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a visitor may see for one locale. The `page` relation must be set to read the layout.
 *
 * @mixin PageTranslation
 */
class PublicPageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'locale' => $this->locale,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'path' => $this->path,
            'layout' => $this->page?->layout,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'canonical_url' => self::absoluteUrl($this->locale, $this->path),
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
        $translations = $this->page?->translations;

        if ($translations === null || $translations->count() < 2) {
            return [];
        }

        $alternates = $translations
            ->sortBy('locale')
            ->map(fn (PageTranslation $translation): array => [
                'hreflang' => $translation->locale,
                'url' => self::absoluteUrl($translation->locale, $translation->path),
            ])
            ->values()
            ->all();

        $default = $this->page->translationFor(LocaleEnum::default());

        if ($default !== null) {
            $alternates[] = ['hreflang' => 'x-default', 'url' => self::absoluteUrl($default->locale, $default->path)];
        }

        return $alternates;
    }

    /**
     * The public address of one translation, built from APP_URL. It does not depend on the request host, because the
     * props are cached. The default-locale homepage is the root address `/`.
     */
    private static function absoluteUrl(string $locale, string $path): string
    {
        $base = rtrim((string) config('app.url'), '/');

        if ($path === PagePath::HOMEPAGE) {
            return $locale === LocaleEnum::default() ? $base.'/' : $base.'/'.$locale;
        }

        return $base.'/'.$locale.'/'.$path;
    }
}
