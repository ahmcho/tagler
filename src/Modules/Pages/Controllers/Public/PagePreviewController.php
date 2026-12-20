<?php

namespace Tagler\Modules\Pages\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Media\Enums\CacheControlEnum;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Media\Enums\HttpHeaderValueEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Services\PageChildrenResolver;
use Tagler\Modules\Pages\Services\PageComponentResolver;
use Tagler\Modules\Pages\Services\PublicPagePropsBuilder;
use Tagler\Modules\Pages\Support\PageCode\PageCodeRunner;
use Tagler\Modules\Theme\Support\PublicThemeView;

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
        PublicThemeView $view,
        PageCodeRunner $code,
    ): HttpResponse {
        $page->load('translations');

        $translation = $page->translationFor($locale);

        abort_if($translation === null, HttpResponse::HTTP_NOT_FOUND);

        app()->setLocale($locale);

        $variables = $code->run($page, $locale, $request);

        $response = $variables instanceof HttpResponse ? $variables : $view->respond($request, $components->templateFor($page), [
            ...$variables,
            ...(new PublicPagePropsBuilder)->forTranslation($translation),
            'children' => $children->forTranslation($translation),
        ]);

        $response->headers->set(HttpHeaderEnum::XRobotsTag->value, HttpHeaderValueEnum::NoIndexNoFollow->value);
        $response->headers->set(HttpHeaderEnum::CacheControl->value, CacheControlEnum::NoStorePrivate->value);

        return $response;
    }
}
