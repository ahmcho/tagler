<?php

namespace App\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Blog\Middleware\CountPostView;
use App\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use App\Modules\Blog\Services\PublicBlogProps;
use App\Modules\Pages\Controllers\PublicNotFoundController;
use App\Modules\Settings\Support\LocalDateFormatter;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public blog: the post list of a locale and one post. Routes are in routes/public.php. A post must be live and
 * must exist in the requested locale. Nothing falls back to another locale.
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
        app()->setLocale($locale);
        $pageNumber = filter_var($request->query('page', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $props = $pageNumber === false ? null : $this->props->forIndex($locale, $pageNumber);

        if ($props === null) {
            return PublicNotFoundController::response($request);
        }

        return $this->render($request, $this->themes->componentFor('blog.index', self::INDEX_VIEW), $props);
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
