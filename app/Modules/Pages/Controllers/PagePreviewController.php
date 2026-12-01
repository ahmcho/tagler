<?php

namespace App\Modules\Pages\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Services\PageChildrenResolver;
use App\Modules\Pages\Services\PageComponentResolver;
use App\Modules\Pages\Services\PublicPagePropsBuilder;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Shows the saved version of a page, whatever its status and publish time. The signed link on the route
 * is the only access check. The props are built from the database, never from the cache, so the preview
 * always shows the saved version. The response is never indexed and never cached.
 */
class PagePreviewController extends Controller
{
    public function __invoke(
        Request $request,
        Page $page,
        string $locale,
        PageChildrenResolver $children,
        PageComponentResolver $components,
        ThemeServiceContract $themes,
    ): HttpResponse {
        $page->load('translations');

        $translation = $page->translationFor($locale);

        abort_if($translation === null, HttpResponse::HTTP_NOT_FOUND);

        app()->setLocale($locale);

        $translation->setRelation('page', $page);

        Inertia::setRootView('public');

        $response = Inertia::render($components->forPage($page), [
            ...(new PublicPagePropsBuilder)->forTranslation($translation),
            'children' => $children->forTranslation($translation),
            'theme' => ['tokens' => $themes->activeTokens()],
        ])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
