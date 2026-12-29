<?php

namespace Tagler\Modules\Theme\Support\Twig;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\MediaUrlService;
use Tagler\Modules\Notifications\Support\SubscribeForm;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Repositories\Contracts\PageRepositoryContract;
use Tagler\Modules\Pages\Support\PageHtmlSanitizer;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\ThemeSource;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * The CMS functions, filters and tags a theme may use. One instance serves one render, so it may hold the theme,
 * the locale and the sources of that request. It never outlives the render, so Octane workers share nothing.
 */
final class ThemeTwigExtension extends AbstractExtension
{
    /** @var list<array{title: string, url: string, children: list<mixed>}>|null */
    private ?array $pageTree = null;

    /**
     * @param  Collection<int, ThemeSource>  $sources  Every source of the theme, with its body
     * @param  array<string, string>  $tokens  The CSS custom properties of the theme settings
     * @param  list<ThemeSource>  $overrides  The unsaved sources of a preview
     */
    public function __construct(
        private readonly string $themeSlug,
        private readonly string $locale,
        private readonly Collection $sources,
        private readonly array $tokens,
        private readonly PageHtmlSanitizer $sanitizer,
        private readonly MediaRepositoryContract $media,
        private readonly MediaUrlService $mediaUrls,
        private readonly PageRepositoryContract $pages,
        private readonly array $overrides = [],
    ) {}

    public function getTokenParsers(): array
    {
        return [new PartialTokenParser];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cms_head', $this->head(...), ['needs_context' => true, 'is_safe' => ['html']]),
            new TwigFunction('content', $this->content(...), ['is_safe' => ['html']]),
            new TwigFunction('asset', $this->asset(...)),
            new TwigFunction('media', $this->mediaUrl(...)),
            new TwigFunction('url', fn (string $path = ''): string => url($path)),
            new TwigFunction('pages', $this->pageTree(...)),
            // A form that posts to an on{Event}() handler of a page code section needs the token: `<input type="hidden" name="_token" value="{{ csrf_token() }}">`.
            new TwigFunction('csrf_token', fn (): string => csrf_token() ?? ''),
            new TwigFunction('subscribe_form', fn (): string => SubscribeForm::render($this->locale), ['is_safe' => ['html']]),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('trans', $this->translate(...)),
        ];
    }

    /**
     * The search, sharing and language tags of the page, and the theme settings as CSS custom properties.
     *
     * @param  array<string, mixed>  $context
     */
    public function head(array $context): string
    {
        $tokens = collect($this->tokens)
            ->map(fn (string $value, string $property): string => $property.':'.$value.';')
            ->implode('');

        // A setting value is validated on save; dropping `<` also keeps it from closing the style element.
        $style = $tokens === '' ? '' : '<style>:root{'.str_replace('<', '', $tokens).'}</style>';

        return view('partials.public-head', ['props' => $context['page'] ?? null])->render().$style;
    }

    /**
     * A content block in the request locale, or in the fallback locale when it is missing there. The HTML is
     * sanitized as a page body is. A missing block gives an empty string.
     */
    public function content(string $name): string
    {
        $block = $this->findSource(ThemeSourceTypeEnum::Content, $name, $this->locale)
            ?? $this->findSource(ThemeSourceTypeEnum::Content, $name, (string) config('app.fallback_locale'));

        return $block === null ? '' : $this->sanitizer->sanitize($block->body);
    }

    /**
     * The address of a CSS or JS asset. The content hash in it changes on every edit, so browsers may cache it
     * for a year. A missing asset gives an empty string. An unsaved asset of a preview is a `data:` address, because
     * the asset route serves saved bodies only.
     */
    public function asset(string $path): string
    {
        $asset = $this->findSource(ThemeSourceTypeEnum::Asset, $path, null);

        if ($asset === null) {
            return '';
        }

        if (in_array($asset, $this->overrides, true)) {
            $mime = str_ends_with($path, '.js') ? 'text/javascript' : 'text/css';

            return 'data:'.$mime.';base64,'.base64_encode($asset->body);
        }

        return route('themes.assets', ['slug' => $this->themeSlug, 'hash' => self::hash($asset->body), 'path' => $path], absolute: false);
    }

    /**
     * The public address of a Media library file, or null when it is missing or not public.
     */
    public function mediaUrl(int $id): ?string
    {
        try {
            /** @var Media $media */
            $media = $this->media->findById($id);
        } catch (ModelNotFoundException) {
            return null;
        }

        return $this->mediaUrls->appPublicUrl($media);
    }

    /**
     * The live pages of the locale as a tree, each level sorted by title. A page whose parent is not live in the
     * locale is left out with its children.
     *
     * @return list<array{title: string, url: string, children: list<mixed>}>
     */
    public function pageTree(): array
    {
        if ($this->pageTree !== null) {
            return $this->pageTree;
        }

        $byParent = $this->pages->liveInLocale($this->locale, LocalDateFormatter::now())
            ->groupBy(fn (Page $page): int => $page->parent_id ?? 0);

        $build = function (int $parentId) use (&$build, $byParent): array {
            return array_values(collect($byParent->get($parentId, []))
                ->sortBy(fn (Page $page): string => (string) $page->translationFor($this->locale)?->title, SORT_NATURAL | SORT_FLAG_CASE)
                ->map(fn (Page $page): array => [
                    'title' => (string) $page->translationFor($this->locale)?->title,
                    'url' => (string) $page->publicUrl($this->locale),
                    'children' => $build($page->id),
                ])
                ->all());
        };

        return $this->pageTree = $build(0);
    }

    /**
     * A theme string. The key is always read under `theme.{slug}.`, so a theme cannot read other CMS strings.
     *
     * @param  array<string, string|int>  $replace
     */
    public function translate(string $key, array $replace = []): string
    {
        return (string) __("theme.{$this->themeSlug}.{$key}", $replace);
    }

    /**
     * The content hash an asset address carries.
     */
    public static function hash(string $body): string
    {
        return substr(md5($body), 0, 12);
    }

    private function findSource(ThemeSourceTypeEnum $type, string $name, ?string $locale): ?ThemeSource
    {
        return $this->sources->first(
            fn (ThemeSource $source): bool => $source->type === $type && $source->name === $name && $source->locale === $locale,
        );
    }
}
