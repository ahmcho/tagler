<?php

namespace App\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Services\PublicBlogProps;
use App\Modules\Theme\Support\PublicThemeView;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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

        $response = $view->respond($request, 'blog-post', $props->forPost($post, $locale, cached: false), PublicBlogController::POST_VIEW);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
