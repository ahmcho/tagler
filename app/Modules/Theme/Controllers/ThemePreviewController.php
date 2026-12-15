<?php

namespace App\Modules\Theme\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Blog\Services\PublicBlogProps;
use App\Modules\Meta\Services\SeoMetaResolver;
use App\Modules\Pages\Resources\PublicPageResource;
use App\Modules\Settings\Support\LocalDateFormatter;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Shows one template of any installed theme with sample content and its saved settings. The theme does not need to
 * be active. The response is never indexed and never cached.
 */
class ThemePreviewController extends Controller
{
    public function __invoke(Request $request, ThemeServiceContract $themes, string $slug, string $template): HttpResponse
    {
        $theme = $themes->findOrFail($slug);

        abort_unless($theme->provides($template), HttpResponse::HTTP_NOT_FOUND);

        Inertia::setRootView('public');

        $locale = app()->getLocale();

        $response = Inertia::render("theme/{$theme->slug}/{$template}", [
            'page' => [
                'locale' => $locale,
                'title' => __('theme.preview.title'),
                'subtitle' => __('theme.preview.subtitle'),
                'path' => 'preview',
                'layout' => null,
                'seo' => Arr::except(app(SeoMetaResolver::class)->fallback(__('theme.preview.title')), 'canonical_url'),
                'canonical_url' => null,
                'alternates' => [],
                'og_locale' => PublicPageResource::ogLocaleFor($locale),
            ],
            ...$this->sampleContent($template, $locale),
            'theme' => ['tokens' => $themes->tokensFor($theme)],
        ])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * Sample content in the props shape each template receives. The blog templates get a post list or one post.
     *
     * @return array<string, mixed>
     */
    private function sampleContent(string $template, string $locale): array
    {
        $body = '<p>'.e(__('theme.preview.body')).'</p>';
        $date = LocalDateFormatter::date(LocalDateFormatter::now());
        $post = fn (int $number): array => [
            'title' => __('theme.preview.post', ['number' => $number]),
            'subtitle' => null,
            'excerpt' => __('theme.preview.excerpt'),
            'url' => "/{$locale}/preview/post-{$number}",
            'cover' => null,
            'published_at' => $date,
            'author_name' => __('theme.preview.author'),
        ];

        return match ($template) {
            'blog.index' => [
                'posts' => [$post(1), $post(2)],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 2,
                    'previous_url' => null,
                    'next_url' => "/{$locale}/preview?page=2",
                    'label' => __('blog.public.page_of', ['number' => 1, 'total' => 2]),
                ],
                'labels' => PublicBlogProps::labels(),
            ],
            'blog.post' => [
                'post' => [
                    ...Arr::except($post(1), 'author_name'),
                    'view_count' => 12,
                    'views_label' => trans_choice('blog.public.views', 12, ['count' => 12]),
                    'author' => ['name' => __('theme.preview.author'), 'bio' => __('theme.preview.bio'), 'avatar' => null],
                    'series' => [
                        'title' => __('theme.preview.series'),
                        'label' => __('blog.public.part_of', ['number' => 1, 'total' => 2]),
                        'parts' => [
                            ['title' => __('theme.preview.post', ['number' => 1]), 'url' => "/{$locale}/preview/post-1", 'current' => true],
                            ['title' => __('theme.preview.post', ['number' => 2]), 'url' => "/{$locale}/preview/post-2", 'current' => false],
                        ],
                    ],
                    'categories' => [['name' => __('blog.public.categories'), 'url' => "/{$locale}/preview/category"]],
                    'tags' => [['name' => __('blog.public.tags'), 'url' => "/{$locale}/preview/tag"]],
                    'related' => [$post(2), $post(3)],
                    'previous' => null,
                    'next' => ['title' => __('theme.preview.post', ['number' => 2]), 'url' => "/{$locale}/preview/post-2"],
                ],
                'body' => $body,
                'labels' => PublicBlogProps::labels(),
            ],
            default => [
                'body' => $body,
                'children' => [
                    ['title' => __('theme.preview.child', ['number' => 1]), 'url' => "/{$locale}/preview/child-1"],
                    ['title' => __('theme.preview.child', ['number' => 2]), 'url' => "/{$locale}/preview/child-2"],
                ],
            ],
        };
    }
}
