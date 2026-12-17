<?php

namespace Tagler\Modules\Theme\Controllers;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Support\Twig\ThemeTwigExtension;

/**
 * Serves a theme's CSS or JS asset to visitors. The address carries the content hash, so the response may be cached
 * for a year: an edit changes the address. A hash that does not match the current body gives a 404.
 */
class ThemeAssetController extends Controller
{
    private const array CONTENT_TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
    ];

    public function __invoke(ThemeSourceServiceContract $sources, string $slug, string $hash, string $path): Response
    {
        $contentType = self::CONTENT_TYPES[pathinfo($path, PATHINFO_EXTENSION)] ?? null;
        $asset = $contentType === null ? null : $sources->findAsset($slug, $path);

        abort_if($asset === null || ThemeTwigExtension::hash($asset->body) !== $hash, Response::HTTP_NOT_FOUND);

        return response($asset->body, Response::HTTP_OK, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
