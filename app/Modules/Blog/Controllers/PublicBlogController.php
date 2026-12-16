<?php

namespace App\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Blog\Middleware\CountPostView;
use App\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use App\Modules\Blog\Services\PublicBlogProps;
use App\Modules\Pages\Controllers\PublicNotFoundController;
use App\Modules\Settings\Support\LocalDateFormatter;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public blog: the post list of a locale, the list of one category or tag, and one post. Routes are in routes/public.php. A post must be live and
 * must exist in the requested locale, and so must a category or tag. Nothing falls back to another locale. The
 * category and tag lists use the `blog.index` template.
 */
class PublicBlogController extends Controller
{
    public const string INDEX_VIEW = 'blog/public/index';

    public const string POST_VIEW = 'blog/public/show';

    public function __construct(
        private readonly PublicBlogProps $props,
        private readonly ThemeServiceContract $themes,
    ) {}

    public function index(Request $request, string $locale): Response
    {
        return $this->renderList($request, $locale, fn (int $pageNumber): ?array => $this->props->forIndex($locale, $pageNumber));
    }

    public function category(Request $request, string $locale, string $slug): Response
    {
        return $this->renderList($request, $locale, fn (int $pageNumber): ?array => $this->props->forCategory($locale, $slug, $pageNumber));
    }

    public function tag(Request $request, string $locale, string $slug): Response
    {
        return $this->renderList($request, $locale, fn (int $pageNumber): ?array => $this->props->forTag($locale, $slug, $pageNumber));
    }

    /**
     * The RSS 2.0 feed of a locale: the newest live posts, excerpt only.
     */
    public function feed(string $locale): Response
    {
        app()->setLocale($locale);

        return response()->view('blog.feed', $this->props->forFeed($locale), 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function show(Request $request, PostRepositoryContract $posts, string $locale, string $slug): Response
    {
        app()->setLocale($locale);
        $post = $posts->findLiveBySlug($locale, $slug, LocalDateFormatter::now());

        if ($post === null) {
            return PublicNotFoundController::response($request);
        }

        $request->attributes->set(CountPostView::POST_ATTRIBUTE, $post->id);

        return $this->render($request, $this->themes->componentFor('blog.post', self::POST_VIEW), $this->props->forPost($post, $locale));
    }

    /**
     * A list page, or the 404 page when the page number is not a positive integer or the props builder finds nothing.
     *
     * @param  Closure(int): (array<string, mixed>|null)  $props
     */
    private function renderList(Request $request, string $locale, Closure $props): Response
    {
        app()->setLocale($locale);
        $pageNumber = filter_var($request->query('page', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $listProps = $pageNumber === false ? null : $props($pageNumber);

        if ($listProps === null) {
            return PublicNotFoundController::response($request);
        }

        return $this->render($request, $this->themes->componentFor('blog.index', self::INDEX_VIEW), $listProps);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function render(Request $request, string $component, array $props): Response
    {
        Inertia::setRootView('public');

        return Inertia::render($component, [
            ...$props,
            'theme' => ['tokens' => $this->themes->activeTokens()],
        ])->toResponse($request);
    }
}
