<?php

namespace App\Modules\Theme\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Meta\Services\SeoMetaResolver;
use App\Modules\Pages\Resources\PublicPageResource;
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
            'body' => '<p>'.e(__('theme.preview.body')).'</p>',
            'children' => [
                ['title' => __('theme.preview.child', ['number' => 1]), 'url' => "/{$locale}/preview/child-1"],
                ['title' => __('theme.preview.child', ['number' => 2]), 'url' => "/{$locale}/preview/child-2"],
            ],
            'theme' => ['tokens' => $themes->tokensFor($theme)],
        ])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
