<?php

namespace App\Modules\Pages\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Meta\Services\SeoMetaResolver;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Pages\Resources\PublicPageResource;
use App\Modules\Pages\Services\PageComponentResolver;
use App\Modules\Theme\Support\PublicThemeView;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

/**
 * The 404 page for visitors. Its props have the same shape as a public page, so the theme's `404` template and the
 * plain fallback both receive a `page`, no body and no children.
 */
class PublicNotFoundController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return self::response($request);
    }

    public static function response(Request $request): Response
    {
        $locale = (string) $request->segment(1);

        if (LocaleEnum::isSupported($locale)) {
            app()->setLocale($locale);
        }

        $locale = app()->getLocale();
        $title = __('pages.public.not_found_title');

        return app(PublicThemeView::class)->respond($request, PageComponentResolver::NOT_FOUND_TEMPLATE, [
            'page' => [
                'locale' => $locale,
                'title' => $title,
                'subtitle' => null,
                'path' => '',
                'layout' => null,
                'seo' => Arr::except(app(SeoMetaResolver::class)->fallback($title), 'canonical_url'),
                'canonical_url' => null,
                'alternates' => [],
                'og_locale' => PublicPageResource::ogLocaleFor($locale),
            ],
            'body' => null,
            'children' => [],
        ], PageComponentResolver::NOT_FOUND_VIEW, Response::HTTP_NOT_FOUND);
    }
}
