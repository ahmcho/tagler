<?php

namespace Tagler\Modules\Blog\Controllers\Public;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Blog\Enums\PostViewKeyEnum;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Services\PublicBlogProps;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Pages\Controllers\Public\PublicNotFoundController;
use Tagler\Modules\Pages\Support\PageCode\PageCodeRunner;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Theme\Support\PublicThemeView;

/**
 * The public blog: the post list of a locale, the list of one category or tag, and one post. Routes are in routes/public.php. A post must be live and
 * must exist in the requested locale, and so must a category or tag. Nothing falls back to another locale. The
 * category and tag lists use the `blog-index` template.
 */
class PublicBlogController extends Controller
{
    public function __construct(
        private readonly PublicBlogProps $props,
        private readonly PublicThemeView $view,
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

        return response()->view('blog.feed', $this->props->forFeed($locale), Response::HTTP_OK, [HttpHeaderEnum::ContentType->value => 'application/rss+xml; charset=UTF-8']);
    }

    /**
     * One post. Its code section runs first, and the variables it sets go to Twig without replacing the post's own
     * props. A POST to the same address calls an on{Event}() handler of the code section (see PageCodeRunner).
     */
    public function show(Request $request, PostRepositoryContract $posts, PageCodeRunner $code, string $locale, string $slug): Response
    {
        app()->setLocale($locale);
        $post = $posts->findLiveBySlug($locale, $slug, LocalDateFormatter::now());

        if ($post === null) {
            return PublicNotFoundController::response($request);
        }

        $request->attributes->set(PostViewKeyEnum::PostAttribute->value, $post->id);

        $variables = $code->run($post, $locale, $request);

        if ($variables instanceof Response) {
            return $variables;
        }

        return $this->view->respond($request, 'blog-post', [...$variables, ...$this->props->forPost($post, $locale)]);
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

        return $this->view->respond($request, 'blog-index', $listProps);
    }
}
