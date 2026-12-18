<?php

namespace Tagler\Modules\Pages\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Resources\PublicPageResource;
use Tagler\Modules\Pages\Services\PageComponentResolver;
use Tagler\Modules\Theme\Support\PublicThemeView;

/**
 * The 404 page for visitors. Its props have the same shape as a public page, so the theme's `404` template receives
 * a `page`, no body and no children.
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
        ], Response::HTTP_NOT_FOUND);
    }
}
