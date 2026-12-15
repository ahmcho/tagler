<?php

namespace App\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Services\PublicBlogProps;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the saved version of a post, whatever its status and publish time. The signed link on the route is the only
 * access check. The props skip the cache, and the response is never indexed and never cached.
 */
class PostPreviewController extends Controller
{
    public function __invoke(Request $request, Post $post, string $locale, PublicBlogProps $props, ThemeServiceContract $themes): Response
    {
        $post->load('translations');

        abort_if($post->translationFor($locale) === null, Response::HTTP_NOT_FOUND);

        app()->setLocale($locale);
        Inertia::setRootView('public');

        $response = Inertia::render($themes->componentFor('blog.post', PublicBlogController::POST_VIEW), [
            ...$props->forPost($post, $locale, cached: false),
            'theme' => ['tokens' => $themes->activeTokens()],
        ])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
