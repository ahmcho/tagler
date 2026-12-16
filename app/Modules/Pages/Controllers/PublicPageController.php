<?php

namespace App\Modules\Pages\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Pages\Services\Contracts\PublicPagePropsContract;
use App\Modules\Pages\Services\PageChildrenResolver;
use App\Modules\Pages\Services\PageComponentResolver;
use App\Modules\Pages\Services\PageResolver;
use App\Modules\Theme\Support\PublicThemeView;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves public pages. `/` is the default-locale homepage. `/{locale}` and
 * `/{locale}/{path}` serve one locale. Routes are in routes/public.php.
 * The active theme renders the page with Twig; see PublicThemeView.
 */
class PublicPageController extends Controller
{
    public function __invoke(
        Request $request,
        PageResolver $resolver,
        PageChildrenResolver $children,
        PageComponentResolver $components,
        PublicPagePropsContract $props,
        PublicThemeView $view,
    ): Response {
        $locale = (string) ($request->route('locale') ?? LocaleEnum::default());
        $path = (string) ($request->route('path') ?? '');

        $page = $resolver->resolve($locale, $path);

        if ($page === null) {
            return PublicNotFoundController::response($request);
        }

        app()->setLocale($locale);

        $translation = $page->translationFor($locale);

        if ($translation === null) {
            return PublicNotFoundController::response($request);
        }

        return $view->respond($request, $components->templateFor($page), [
            ...$props->forTranslation($translation),
            'children' => $children->forTranslation($translation),
        ], PageComponentResolver::PAGE_VIEW);
    }
}
