<?php

namespace Tagler\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Services\PublicBlogProps;
use Tagler\Modules\Theme\Support\PublicThemeView;

/**
 * Shows the saved version of a post, whatever its status and publish time. The signed link on the route is the only
 * access check. The props skip the cache, and the response is never indexed and never cached.
 */
class PostPreviewController extends Controller
{
    public function __invoke(Request $request, Post $post, string $locale, PublicBlogProps $props, PublicThemeView $view): Response
    {
        $post->load('translations');

        abort_if($post->translationFor($locale) === null, Response::HTTP_NOT_FOUND);

        app()->setLocale($locale);

        $response = $view->respond($request, 'blog-post', $props->forPost($post, $locale, cached: false));

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
