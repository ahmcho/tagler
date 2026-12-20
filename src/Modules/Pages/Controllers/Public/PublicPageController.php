<?php

namespace Tagler\Modules\Pages\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Services\Contracts\PublicPagePropsContract;
use Tagler\Modules\Pages\Services\PageChildrenResolver;
use Tagler\Modules\Pages\Services\PageComponentResolver;
use Tagler\Modules\Pages\Services\PageResolver;
use Tagler\Modules\Pages\Support\PageCode\PageCodeRunner;
use Tagler\Modules\Theme\Support\PublicThemeView;

/**
 * Serves public pages. `/` is the default-locale homepage. `/{locale}` and
 * `/{locale}/{path}` serve one locale. Routes are in routes/public.php.
 * The active theme renders the page with Twig; see PublicThemeView. The page's code section runs first, and the
 * variables it sets go to Twig. They never replace the page's own props. See PageCodeRunner.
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
        PageCodeRunner $code,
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

        $variables = $code->run($page, $locale, $request);

        if ($variables instanceof Response) {
            return $variables;
        }

        return $view->respond($request, $components->templateFor($page), [
            ...$variables,
            ...$props->forTranslation($translation),
            'children' => $children->forTranslation($translation),
        ]);
    }
}
