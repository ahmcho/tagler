<?php

namespace App\Modules\Theme\Support;

use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a public page. The active theme renders it with Twig when it has the source. Otherwise the plain React view
 * renders it.
 *
 * Template keys: `page` renders the page's layout (`default` when the theme lacks it); `home`, `blog-index`,
 * `blog-post` and `404` render the template of that name, which extends the `layout` variable.
 *
 * ponytail: the React fallback goes with the React public path in #17; then a missing source is a render error.
 */
final class PublicThemeView
{
    public const string DEFAULT_LAYOUT = 'default';

    /** The templates the public site renders. A theme edits them but cannot add or delete one. */
    public const array TEMPLATES = ['home', 'blog-index', 'blog-post', '404'];

    public function __construct(
        private readonly ThemeServiceContract $themes,
        private readonly ThemeRenderer $renderer,
    ) {}

    /**
     * @param  array<string, mixed>  $props  The public props: `page` and, by page type, `body`, `children`, `posts`, `post` and `pagination`
     */
    public function respond(Request $request, string $templateKey, array $props, string $fallbackComponent, int $status = Response::HTTP_OK): Response
    {
        $theme = $this->themes->activeTheme();
        $layout = $theme !== null && $theme->has(ThemeSourceTypeEnum::Layout, (string) ($props['page']['layout'] ?? ''))
            ? (string) $props['page']['layout']
            : self::DEFAULT_LAYOUT;
        [$type, $name] = $templateKey === 'page'
            ? [ThemeSourceTypeEnum::Layout, $layout]
            : [ThemeSourceTypeEnum::Template, $templateKey];

        if ($theme === null || ! $theme->has($type, $name)) {
            return $this->react($request, $fallbackComponent, $props, $status);
        }

        // A visit from a React page (a link or a prefetch) cannot show Twig HTML, so it becomes a full page load.
        if ($request->header('X-Inertia') !== null) {
            return Inertia::location($request->fullUrl());
        }

        $locale = app()->getLocale();
        $html = $this->renderer->render($theme, ThemeRenderer::templateName($type, $name), $locale, [
            ...$props,
            'page' => [...$props['page'], 'body' => $props['body'] ?? null, 'children' => $props['children'] ?? []],
            'site' => [
                'name' => $props['page']['seo']['site_name'] ?? config('app.name'),
                'url' => rtrim((string) config('app.url'), '/'),
                'locales' => LocaleEnum::codes(),
            ],
            'theme' => $this->themes->settingsFor($theme),
            'locale' => $locale,
            'alternates' => $props['page']['alternates'] ?? [],
            'layout' => ThemeRenderer::templateName(ThemeSourceTypeEnum::Layout, $layout),
        ]);

        return response($html, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function react(Request $request, string $component, array $props, int $status): Response
    {
        Inertia::setRootView('public');

        return Inertia::render($component, [...$props, 'theme' => ['tokens' => $this->themes->activeTokens()]])
            ->toResponse($request)
            ->setStatusCode($status);
    }
}
