<?php

namespace App\Modules\Blog\Services;

use App\Models\User;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use App\Modules\Blog\Support\PublicPostCache;
use App\Modules\Media\Models\Media;
use App\Modules\Media\Services\MediaUrlService;
use App\Modules\Meta\Services\SeoMetaResolver;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Pages\Resources\PublicPageResource;
use App\Modules\Settings\Enums\SettingKeyEnum;
use App\Modules\Settings\Services\Contracts\SettingServiceContract;
use App\Modules\Settings\Support\LocalDateFormatter;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;

/**
 * The props of the public blog. Every `page` prop has the shape of a public page, because the root view reads its
 * head tags from it. Only what changes on a save is cached: the post's head values, cover and body. What changes
 * with the clock or with another record (liveness of the series parts, the author's profile, the view count and the
 * formatted date) is added on every request.
 */
class PublicBlogProps
{
    public function __construct(
        private readonly PostRepositoryContract $posts,
        private readonly PublicPostCache $cache,
        private readonly SeoMetaResolver $seo,
        private readonly MediaUrlService $mediaUrls,
        private readonly SettingServiceContract $settings,
    ) {}

    /**
     * The props of one post in one locale. Preview passes `$cached = false`, so it always shows the saved version.
     *
     * @return array{page: array<string, mixed>, post: array<string, mixed>, body: string|null, labels: array<string, string>}
     */
    public function forPost(Post $post, string $locale, bool $cached = true): array
    {
        $build = fn (): array => $this->savedPostProps($post, $locale);
        $props = $cached ? $this->cache->remember($post->id, $locale, $build) : $build();
        $now = LocalDateFormatter::now();

        $props['post'] = [
            ...$props['post'],
            'published_at' => LocalDateFormatter::date($post->publishAt() ?? $post->created_at ?? $now),
            'view_count' => $post->view_count,
            'views_label' => trans_choice('blog.public.views', $post->view_count, ['count' => $post->view_count]),
            'author' => $this->author($post, $locale),
            'series' => $this->series($post, $locale, $now),
        ];

        return [...$props, 'labels' => self::labels()];
    }

    /**
     * The props of one page of the blog list, or null when the page number is past the last page.
     *
     * @return array{page: array<string, mixed>, posts: list<array<string, mixed>>, pagination: array<string, mixed>, labels: array<string, string>}|null
     */
    public function forIndex(string $locale, int $pageNumber): ?array
    {
        $perPage = max(1, $this->settings->integer(SettingKeyEnum::BlogPostsPerPage, 10));
        $paginator = $this->posts->livePage($locale, LocalDateFormatter::now(), $perPage, $pageNumber);

        if ($pageNumber > 1 && $pageNumber > $paginator->lastPage()) {
            return null;
        }

        $title = __('blog.public.index_title');
        $indexUrl = fn (string $code, int $number = 1): string => rtrim((string) config('app.url'), '/')
            .'/'.$code.'/'.config('modules.blog.path').($number > 1 ? '?page='.$number : '');
        $relativeUrl = fn (int $number): string => '/'.$locale.'/'.config('modules.blog.path').($number > 1 ? '?page='.$number : '');

        return [
            'page' => [
                'locale' => $locale,
                'title' => $title,
                'subtitle' => null,
                'path' => (string) config('modules.blog.path'),
                'layout' => null,
                'seo' => Arr::except($this->seo->fallback($title), 'canonical_url'),
                'canonical_url' => $indexUrl($locale, $pageNumber),
                'alternates' => $pageNumber > 1 ? [] : $this->indexAlternates($indexUrl),
                'og_locale' => PublicPageResource::ogLocaleFor($locale),
            ],
            'posts' => array_map(fn (Post $post): array => [
                'title' => (string) $post->translationFor($locale)?->title,
                'subtitle' => $post->translationFor($locale)?->subtitle,
                'excerpt' => $post->translationFor($locale)?->excerpt,
                'url' => (string) $post->publicUrl($locale),
                'cover' => $this->image($post->coverImage(), (string) $post->translationFor($locale)?->title),
                'published_at' => LocalDateFormatter::date($post->publishAt() ?? $post->created_at),
                'author_name' => $post->author?->name,
            ], $paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'previous_url' => $paginator->currentPage() > 1 ? $relativeUrl($paginator->currentPage() - 1) : null,
                'next_url' => $paginator->hasMorePages() ? $relativeUrl($paginator->currentPage() + 1) : null,
                'label' => __('blog.public.page_of', ['number' => $paginator->currentPage(), 'total' => $paginator->lastPage()]),
            ],
            'labels' => self::labels(),
        ];
    }

    /**
     * Words a theme shows around the content, in the request locale. Themes cannot read the CMS translations. The
     * theme preview uses them too.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'blog' => __('blog.public.index_title'),
            'about_author' => __('blog.public.about_author'),
            'series' => __('blog.public.series'),
            'previous' => __('blog.public.previous'),
            'next' => __('blog.public.next'),
            'empty' => __('blog.public.empty'),
            'read_more' => __('blog.public.read_more'),
            'by' => __('blog.public.by'),
        ];
    }

    /**
     * @return array{page: array<string, mixed>, post: array<string, mixed>, body: string|null}
     */
    private function savedPostProps(Post $post, string $locale): array
    {
        $post->loadMissing(['translations', 'cover', 'seoMeta.ogImage', 'seoMeta.twitterImage']);
        $translation = $post->translationFor($locale);
        $seo = $this->seo->resolve($post, $locale);
        $canonicalUrl = Arr::pull($seo, 'canonical_url');

        return [
            'page' => [
                'locale' => $locale,
                'title' => (string) $translation?->title,
                'subtitle' => $translation?->subtitle,
                'path' => ltrim((string) $post->publicUrl($locale), '/'),
                'layout' => null,
                'seo' => $seo,
                'canonical_url' => $canonicalUrl,
                'alternates' => $this->postAlternates($post),
                'og_locale' => PublicPageResource::ogLocaleFor($locale),
            ],
            'post' => [
                'title' => (string) $translation?->title,
                'subtitle' => $translation?->subtitle,
                'excerpt' => $translation?->excerpt,
                'url' => (string) $post->publicUrl($locale),
                'cover' => $this->image($post->coverImage(), (string) $translation?->title),
            ],
            'body' => $post->renderedBody($locale),
        ];
    }

    /**
     * The author box, or null when the post has no author.
     *
     * @return array{name: string, bio: string|null, avatar: array{url: string, alt: string, width: int|null, height: int|null}|null}|null
     */
    private function author(Post $post, string $locale): ?array
    {
        /** @var User|null $author */
        $author = $post->author()->with(['translations', 'media'])->first();

        if ($author === null) {
            return null;
        }

        return [
            'name' => $author->name,
            'bio' => $author->translationFor($locale)?->bio,
            'avatar' => $this->image($author->singleMedia(User::AVATAR_COLLECTION), $author->name),
        ];
    }

    /**
     * The "Part N of M" box. Only live parts that exist in this locale count, so N and M are what a visitor can read.
     * Null when the post is in no series, or the series has no title in this locale.
     *
     * @return array{title: string, label: string, parts: list<array{title: string, url: string, current: bool}>}|null
     */
    private function series(Post $post, string $locale, CarbonInterface $now): ?array
    {
        $title = $post->series_id === null ? null : $post->series()->with('translations')->first()?->translationFor($locale)?->title;

        if (! filled($title)) {
            return null;
        }

        $parts = $this->posts->seriesParts($post->series_id)
            ->load('translations')
            ->filter(fn (Post $part): bool => $part->isLive($now) && $part->translationFor($locale) !== null)
            ->values();
        $number = $parts->search(fn (Post $part): bool => $part->is($post));

        return [
            'title' => $title,
            'label' => __('blog.public.part_of', ['number' => $number === false ? '?' : $number + 1, 'total' => $parts->count()]),
            'parts' => $parts->map(fn (Post $part): array => [
                'title' => (string) $part->translationFor($locale)?->title,
                'url' => (string) $part->publicUrl($locale),
                'current' => $part->is($post),
            ])->all(),
        ];
    }

    /**
     * A public image, or null when there is none or it is not public.
     *
     * @return array{url: string, alt: string, width: int|null, height: int|null}|null
     */
    private function image(?Media $media, string $fallbackAlt): ?array
    {
        $url = $media === null ? null : $this->mediaUrls->appPublicUrl($media);

        if ($url === null) {
            return null;
        }

        return [
            'url' => $url,
            'alt' => filled($media->alt_text) ? $media->alt_text : $fallbackAlt,
            'width' => isset($media->metadata['width']) ? (int) $media->metadata['width'] : null,
            'height' => isset($media->metadata['height']) ? (int) $media->metadata['height'] : null,
        ];
    }

    /**
     * One hreflang link per translation, plus `x-default`. Empty when the post has one translation.
     *
     * @return list<array{hreflang: string, url: string}>
     */
    private function postAlternates(Post $post): array
    {
        $locales = $post->availableLocales();

        if (count($locales) < 2) {
            return [];
        }

        sort($locales);
        $alternates = array_map(fn (string $code): array => ['hreflang' => $code, 'url' => (string) $post->absoluteUrl($code)], $locales);

        if (in_array(LocaleEnum::default(), $locales, true)) {
            $alternates[] = ['hreflang' => 'x-default', 'url' => (string) $post->absoluteUrl(LocaleEnum::default())];
        }

        return $alternates;
    }

    /**
     * The blog list exists in every locale.
     *
     * @param  callable(string): string  $indexUrl
     * @return list<array{hreflang: string, url: string}>
     */
    private function indexAlternates(callable $indexUrl): array
    {
        $locales = LocaleEnum::codes();
        sort($locales);

        return [
            ...array_map(fn (string $code): array => ['hreflang' => $code, 'url' => $indexUrl($code)], $locales),
            ['hreflang' => 'x-default', 'url' => $indexUrl(LocaleEnum::default())],
        ];
    }
}
