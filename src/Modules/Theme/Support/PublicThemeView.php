<?php

namespace Tagler\Modules\Theme\Support;

use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Media\Enums\CacheControlEnum;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Media\Enums\HttpHeaderValueEnum;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\ThemeSource;
use Twig\Error\Error;

/**
 * Sends a public page, rendered by the active theme with Twig. With no active theme the site is unavailable (503). A
 * source the theme lacks is a render error.
 *
 * A logged-in admin who started a theme preview sees the previewed theme and its unsaved sources instead, with a bar
 * to leave the preview. A render error then shows its source and line; outside a preview it is a plain server error.
 *
 * Template keys: `page` renders the page's layout (`default` when the theme lacks it); `home`, `blog-index`,
 * `blog-post` and `404` render the template of that name, which extends the `layout` variable.
 *
 * After a form post fails validation, `errors` holds the messages by field (`{field: [messages]}`) and `old` holds the
 * input that was sent. Both are empty otherwise, and the page's own props and code variables win over them.
 */
final readonly class PublicThemeView
{
    public const string DEFAULT_LAYOUT = 'default';

    /** The templates the public site renders. A theme edits them but cannot add or delete one. */
    public const array TEMPLATES = ['home', 'blog-index', 'blog-post', '404'];

    /** The session key of a preview: `{slug, sources: list<{type, name, locale, body}>}`. */
    public const string PREVIEW_SESSION_KEY = 'theme_preview';

    public function __construct(
        private ThemeServiceContract $themes,
        private ThemeRegistryContract $registry,
        private ThemeRenderer $renderer,
    ) {}

    /**
     * @param  array<string, mixed>  $props  The public props: `page` and, by page type, `body`, `children`, `posts`, `post` and `pagination`
     */
    public function respond(Request $request, string $templateKey, array $props, int $status = Response::HTTP_OK): Response
    {
        $preview = $this->preview($request);
        $theme = $preview === null ? $this->themes->activeTheme() : $preview['theme'];

        if ($theme === null) {
            abort(Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $layout = $theme->has(ThemeSourceTypeEnum::Layout, (string) ($props['page']['layout'] ?? ''))
            ? (string) $props['page']['layout']
            : self::DEFAULT_LAYOUT;
        [$type, $name] = $templateKey === 'page'
            ? [ThemeSourceTypeEnum::Layout, $layout]
            : [ThemeSourceTypeEnum::Template, $templateKey];

        // A visit from a React page (a link or a prefetch) cannot show Twig HTML, so it becomes a full page load.
        if ($request->header('X-Inertia') !== null) {
            return Inertia::location($request->fullUrl());
        }

        $locale = app()->getLocale();
        $errors = $request->hasSession() ? $request->session()->get('errors') : null;
        $context = [
            'errors' => $errors instanceof ViewErrorBag ? $errors->getBag('default')->toArray() : [],
            'old' => $request->hasSession() ? $request->session()->getOldInput() : [],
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
        ];

        if ($preview === null) {
            $html = $this->renderer->render($theme, ThemeRenderer::templateName($type, $name), $locale, $context);

            return response($html, $status, [HttpHeaderEnum::ContentType->value => 'text/html; charset=UTF-8']);
        }

        $bar = view('theme.preview-bar', ['theme' => $theme, 'sources' => $preview['sources']])->render();

        try {
            $html = $this->renderer->render($theme, ThemeRenderer::templateName($type, $name), $locale, $context, $preview['sources']);
        } catch (Error $error) {
            $html = view('theme.preview-error', ['error' => $error, 'bar' => $bar])->render();
            $status = Response::HTTP_INTERNAL_SERVER_ERROR;
        }

        // ponytail: the bar goes before the last </body>; a layout without one gets it at the end.
        $end = strripos($html, '</body>');
        $html = $end === false ? $html.$bar : substr_replace($html, $bar, $end, 0);

        return $this->asPreview(response($html, $status, [HttpHeaderEnum::ContentType->value => 'text/html; charset=UTF-8']));
    }

    /**
     * The previewed theme and its unsaved sources, when a logged-in user started a preview of a theme that still
     * exists.
     *
     * @return array{theme: ThemeManifest, sources: list<ThemeSource>}|null
     */
    private function preview(Request $request): ?array
    {
        $state = $request->hasSession() ? $request->session()->get(self::PREVIEW_SESSION_KEY) : null;
        $theme = is_array($state) && auth()->check() ? $this->registry->find((string) ($state['slug'] ?? '')) : null;

        if ($theme === null) {
            return null;
        }

        return [
            'theme' => $theme,
            'sources' => array_values(array_map(
                fn (array $source): ThemeSource => new ThemeSource([...$source, 'type' => ThemeSourceTypeEnum::from($source['type'])]),
                $state['sources'] ?? [],
            )),
        ];
    }

    /**
     * A preview response is never indexed and never cached.
     */
    private function asPreview(Response $response): Response
    {
        $response->headers->set(HttpHeaderEnum::XRobotsTag->value, HttpHeaderValueEnum::NoIndexNoFollow->value);
        $response->headers->set(HttpHeaderEnum::CacheControl->value, CacheControlEnum::NoStorePrivate->value);

        return $response;
    }
}
