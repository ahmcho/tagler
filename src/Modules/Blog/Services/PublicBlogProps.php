<?php

namespace Tagler\Modules\Blog\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Services\MediaUrlService;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Resources\PublicPageResource;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * The props of the public blog. Every `page` prop has the shape of a public page, because the root view reads its
 * head tags from it. Only what changes on a save is cached: the post's head values, cover and body. What changes
 * with the clock or with another record (liveness of the series parts, the author's profile, the view count, the
 * formatted date, the categories and tags, the related posts and the previous and next post) is added on every
 * request.
 */
class PublicBlogProps
{
    public function __construct(
        private readonly PostRepositoryContract $posts,
        private readonly CategoryRepositoryContract $categories,
        private readonly TagRepositoryContract $tags,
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
            'categories' => $this->termLinks($post->categories()->with('translations')->get()->all(), $locale),
            'tags' => $this->termLinks($post->tags()->with('translations')->get()->all(), $locale),
            'related' => $this->posts->relatedLive($post, $locale, $now, (int) config('modules.blog.public.related_limit'))
                ->map(fn (Post $related): array => $this->summary($related, $locale))
                ->all(),
            'previous' => $this->postLink($this->posts->adjacentLive($post, $locale, $now, newer: false), $locale),
            'next' => $this->postLink($this->posts->adjacentLive($post, $locale, $now, newer: true), $locale),
        ];
        $article = $this->articleMeta($post, $props['post']);
        $props['page'] = [
            ...$props['page'],
            'feed' => $this->feedLink($locale),
            'article' => $article,
            'json_ld' => $this->blogPosting($props['page'], $props['post'], $article),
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
        return $this->listProps($locale, $pageNumber, null);
    }

    /**
     * The blog list of one category, or null when the category has no such slug in this locale or the page number
     * is past the last page.
     *
     * @return array{page: array<string, mixed>, posts: list<array<string, mixed>>, pagination: array<string, mixed>, labels: array<string, string>}|null
     */
    public function forCategory(string $locale, string $slug, int $pageNumber): ?array
    {
        $category = $this->categories->findBySlug($locale, $slug);

        return $category === null ? null : $this->listProps($locale, $pageNumber, $category);
    }

    /**
     * The blog list of one tag, or null when the tag has no such slug in this locale or the page number is past the
     * last page.
     *
     * @return array{page: array<string, mixed>, posts: list<array<string, mixed>>, pagination: array<string, mixed>, labels: array<string, string>}|null
     */
    public function forTag(string $locale, string $slug, int $pageNumber): ?array
    {
        $tag = $this->tags->findBySlug($locale, $slug);

        return $tag === null ? null : $this->listProps($locale, $pageNumber, $tag);
    }

    /**
     * The RSS channel of a locale: the newest live posts, each with its excerpt only.
     *
     * @return array{title: string, link: string, feed_url: string, language: string, items: list<array{title: string, link: string, published_at: string, description: string|null}>}
     */
    public function forFeed(string $locale): array
    {
        $posts = $this->posts->livePage($locale, LocalDateFormatter::now(), (int) config('modules.blog.public.feed_limit'), 1)->items();

        return [
            'title' => $this->feedTitle(),
            'link' => $this->absoluteBlogUrl($locale),
            'feed_url' => $this->feedLink($locale)['url'],
            'language' => $locale,
            'items' => array_values(array_map(fn (Post $post): array => [
                'title' => (string) $post->translationFor($locale)?->title,
                'link' => (string) $post->absoluteUrl($locale),
                'published_at' => ($post->publishAt() ?? $post->created_at ?? LocalDateFormatter::now())->toRssString(),
                'description' => $post->translationFor($locale)?->excerpt,
            ], $posts)),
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
            'categories' => __('blog.public.categories'),
            'tags' => __('blog.public.tags'),
            'related' => __('blog.public.related'),
            'previous_post' => __('blog.public.previous_post'),
            'next_post' => __('blog.public.next_post'),
        ];
    }

    /**
     * One page of a blog list: every live post, or the posts of one category or tag. The list path and the language
     * links follow the term, because its slug differs per locale.
     *
     * @return array{page: array<string, mixed>, posts: list<array<string, mixed>>, pagination: array<string, mixed>, labels: array<string, string>}|null
     */
    private function listProps(string $locale, int $pageNumber, Category|Tag|null $term): ?array
    {
        $perPage = max(1, $this->settings->integer(SettingKeyEnum::BlogPostsPerPage, 10));
        $paginator = $this->posts->livePage($locale, LocalDateFormatter::now(), $perPage, $pageNumber, $term);

        if ($pageNumber > 1 && $pageNumber > $paginator->lastPage()) {
            return null;
        }

        $title = $term === null ? __('blog.public.index_title') : (string) $term->translationFor($locale)?->name;
        $path = fn (string $code): string => $term === null ? '/'.$code.'/'.config('modules.blog.path') : (string) $term->publicUrl($code);
        $relativeUrl = fn (string $code, int $number = 1): string => $path($code).($number > 1 ? '?page='.$number : '');
        $absoluteUrl = fn (string $code, int $number = 1): string => rtrim((string) config('app.url'), '/').$relativeUrl($code, $number);

        return [
            'page' => [
                'locale' => $locale,
                'title' => $title,
                'subtitle' => null,
                'path' => Str::after($path($locale), '/'.$locale.'/'),
                'layout' => null,
                'seo' => Arr::except($this->seo->fallback($title), 'canonical_url'),
                'canonical_url' => $absoluteUrl($locale, $pageNumber),
                'alternates' => $pageNumber > 1 ? [] : $this->listAlternates($term?->availableLocales() ?? LocaleEnum::codes(), $absoluteUrl),
                'og_locale' => PublicPageResource::ogLocaleFor($locale),
                'feed' => $this->feedLink($locale),
            ],
            'posts' => array_values(array_map(fn (Post $post): array => $this->summary($post, $locale), $paginator->items())),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'previous_url' => $paginator->currentPage() > 1 ? $relativeUrl($locale, $paginator->currentPage() - 1) : null,
                'next_url' => $paginator->hasMorePages() ? $relativeUrl($locale, $paginator->currentPage() + 1) : null,
                'label' => __('blog.public.page_of', ['number' => $paginator->currentPage(), 'total' => $paginator->lastPage()]),
            ],
            'labels' => self::labels(),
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
        $socialPosts = $this->socialPosts($post);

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
                'social_posts' => $socialPosts,
                // The first one, for themes that show one linked post.
                'social_post' => $socialPosts[0] ?? null,
            ],
            'body' => $post->renderedBody($locale),
        ];
    }

    /**
     * The linked posts of social networks, in display order. One that cannot be embedded is left out.
     *
     * @return list<array{network: string, label: string, icon: string, url: string, embed_url: string, format: string}>
     */
    private function socialPosts(Post $post): array
    {
        $socialPosts = [];

        foreach ($post->social_posts ?? [] as ['network' => $value, 'url' => $url]) {
            $network = SocialNetworkEnum::tryFrom($value);
            $embedUrl = $network?->embedUrl($url);

            if ($network !== null && $embedUrl !== null) {
                $socialPosts[] = [
                    'network' => $network->value,
                    'label' => $network->label(),
                    'icon' => $network->icon(),
                    'url' => $url,
                    'embed_url' => $embedUrl,
                    'format' => $network->format($url)->value,
                ];
            }
        }

        return $socialPosts;
    }

    /**
     * The author box, or null when the post has no author.
     *
     * @return array{name: string, bio: string|null, avatar: array{url: string, alt: string, width: int|null, height: int|null}|null}|null
     */
    private function author(Post $post, string $locale): ?array
    {
        /** @var User|null $author */
        $author = $post->author()->with('translations')->first();

        if ($author === null) {
            return null;
        }

        return [
            'name' => $author->name,
            'bio' => $author->translationFor($locale)?->bio,
            'avatar' => $this->image($author->singleMedia(MediaCollectionEnum::AvatarCollection->value), $author->name),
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
        /** @var string $label */
        $label = __('blog.public.part_of', ['number' => $number === false ? '?' : $number + 1, 'total' => $parts->count()]);

        return [
            'title' => $title,
            'label' => $label,
            'parts' => array_values($parts->map(fn (Post $part): array => [
                'title' => (string) $part->translationFor($locale)?->title,
                'url' => (string) $part->publicUrl($locale),
                'current' => $part->is($post),
            ])->all()),
        ];
    }

    /**
     * A public image, or null when there is none or it is not public. The URL has no host.
     *
     * @return array{url: string, alt: string, width: int|null, height: int|null}|null
     */
    private function image(?Media $media, string $fallbackAlt): ?array
    {
        $url = $media === null ? null : $this->mediaUrls->publicPath($media);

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
     * One language link per locale the list exists in, plus `x-default`. Empty when it exists in one locale.
     *
     * @param  list<string>  $locales
     * @param  callable(string): string  $absoluteUrl
     * @return list<array{hreflang: string, url: string}>
     */
    private function listAlternates(array $locales, callable $absoluteUrl): array
    {
        if (count($locales) < 2) {
            return [];
        }

        sort($locales);
        $alternates = array_map(fn (string $code): array => ['hreflang' => $code, 'url' => $absoluteUrl($code)], $locales);

        if (in_array(LocaleEnum::default(), $locales, true)) {
            $alternates[] = ['hreflang' => 'x-default', 'url' => $absoluteUrl(LocaleEnum::default())];
        }

        return $alternates;
    }

    /**
     * The RSS link of the blog in one locale.
     *
     * @return array{url: string, title: string}
     */
    private function feedLink(string $locale): array
    {
        return ['url' => $this->absoluteBlogUrl($locale).'/feed.xml', 'title' => $this->feedTitle()];
    }

    private function feedTitle(): string
    {
        return $this->settings->string(SettingKeyEnum::AppName).' – '.__('blog.public.index_title');
    }

    private function absoluteBlogUrl(string $locale): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$locale.'/'.config('modules.blog.path');
    }

    /**
     * The `article:*` head values. The section is the first category by name.
     *
     * @param  array<string, mixed>  $postProps
     * @return array{published_time: string, modified_time: string|null, author: string|null, section: string|null, tags: list<string>}
     */
    private function articleMeta(Post $post, array $postProps): array
    {
        return [
            'published_time' => ($post->publishAt() ?? $post->created_at ?? LocalDateFormatter::now())->toIso8601String(),
            'modified_time' => $post->updated_at?->toIso8601String(),
            'author' => $postProps['author']['name'] ?? null,
            'section' => $postProps['categories'][0]['name'] ?? null,
            'tags' => array_column($postProps['tags'], 'name'),
        ];
    }

    /**
     * The schema.org `BlogPosting` of a post, without empty values.
     *
     * @param  array<string, mixed>  $pageProps
     * @param  array<string, mixed>  $postProps
     * @param  array{published_time: string, modified_time: string|null, author: string|null, section: string|null, tags: list<string>}  $article
     * @return array<string, mixed>
     */
    private function blogPosting(array $pageProps, array $postProps, array $article): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $postProps['title'],
            'description' => $postProps['excerpt'],
            'image' => isset($postProps['cover']) ? rtrim((string) config('app.url'), '/').$postProps['cover']['url'] : null,
            'datePublished' => $article['published_time'],
            'dateModified' => $article['modified_time'],
            'author' => $article['author'] === null ? null : ['@type' => 'Person', 'name' => $article['author']],
            'publisher' => ['@type' => 'Organization', 'name' => $pageProps['seo']['site_name']],
            'url' => $pageProps['canonical_url'],
            'mainEntityOfPage' => $pageProps['canonical_url'],
            'inLanguage' => $pageProps['locale'],
            'articleSection' => $article['section'],
            'keywords' => $article['tags'] === [] ? null : implode(', ', $article['tags']),
        ], filled(...));
    }

    /**
     * One post in a public list.
     *
     * @return array{title: string, subtitle: string|null, excerpt: string|null, url: string, cover: array<string, mixed>|null, published_at: string, author_name: string|null}
     */
    private function summary(Post $post, string $locale): array
    {
        $translation = $post->translationFor($locale);

        return [
            'title' => (string) $translation?->title,
            'subtitle' => $translation?->subtitle,
            'excerpt' => $translation?->excerpt,
            'url' => (string) $post->publicUrl($locale),
            'cover' => $this->image($post->coverImage(), (string) $translation?->title),
            'published_at' => LocalDateFormatter::date($post->publishAt() ?? $post->created_at ?? LocalDateFormatter::now()),
            'author_name' => $post->author?->name,
        ];
    }

    /**
     * @return array{title: string, url: string}|null
     */
    private function postLink(?Post $post, string $locale): ?array
    {
        return $post === null ? null : ['title' => (string) $post->translationFor($locale)?->title, 'url' => (string) $post->publicUrl($locale)];
    }

    /**
     * Links to the categories or tags that exist in this locale, by name.
     *
     * @param  array<int, Category|Tag>  $terms
     * @return array<int, array{name: string, url: string}>
     */
    private function termLinks(array $terms, string $locale): array
    {
        return collect($terms)
            ->filter(fn (Category|Tag $term): bool => $term->translationFor($locale) !== null)
            ->map(fn (Category|Tag $term): array => ['name' => (string) $term->translationFor($locale)?->name, 'url' => (string) $term->publicUrl($locale)])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }
}
