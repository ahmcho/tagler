<?php

namespace Tagler\Modules\Theme\Controllers\Public;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Media\Enums\CacheControlEnum;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Media\Enums\HttpHeaderValueEnum;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeContentTypeEnum;
use Tagler\Modules\Theme\Support\Twig\ThemeTwigExtension;

/**
 * Serves a theme's CSS or JS asset to visitors. The address carries the content hash, so the response may be cached
 * for a year: an edit changes the address. A hash that does not match the current body gives a 404.
 */
class ThemeAssetController extends Controller
{
    public function __invoke(ThemeSourceServiceContract $sources, string $slug, string $hash, string $path): Response
    {
        $contentType = ThemeContentTypeEnum::tryFrom(pathinfo($path, PATHINFO_EXTENSION))?->contentType();
        $asset = $contentType === null ? null : $sources->findAsset($slug, $path);

        abort_if($asset === null || ThemeTwigExtension::hash($asset->body) !== $hash, Response::HTTP_NOT_FOUND);

        return response($asset->body, Response::HTTP_OK, [
            HttpHeaderEnum::ContentType->value => $contentType,
            HttpHeaderEnum::CacheControl->value => CacheControlEnum::PublicImmutableYear->value,
            HttpHeaderEnum::XContentTypeOptions->value => HttpHeaderValueEnum::NoSniff->value,
        ]);
    }
}
