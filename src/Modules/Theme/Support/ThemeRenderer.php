<?php

namespace Tagler\Modules\Theme\Support;

use Illuminate\Support\Collection;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Exceptions\InvalidThemeException;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeSourceRepositoryContract;
use Tagler\Modules\Theme\Support\Twig\ThemeTwigExtension;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;

/**
 * Renders a theme's Twig sources in sandbox mode. Each render builds its own Environment from the theme's sources,
 * so no request data survives in an Octane worker. The loader's cache key includes the body, so an edited source
 * compiles to a new class and shows on the next request. Compiled classes stay in memory; nothing is written to disk.
 */
final readonly class ThemeRenderer
{
    /** The tags a theme may use. */
    private const array TAGS = ['extends', 'block', 'if', 'for', 'set', 'apply', 'partial'];

    /** The filters a theme may use. */
    private const array FILTERS = [
        'escape', 'e', 'raw', 'trans', 'date', 'upper', 'lower', 'capitalize', 'title', 'trim', 'length', 'default',
        'join', 'split', 'first', 'last', 'slice', 'keys', 'merge', 'sort', 'reverse', 'replace', 'striptags', 'nl2br',
        'json_encode', 'url_encode', 'format', 'number_format', 'abs', 'round',
    ];

    /** The tests a theme may use, as in `is empty`. */
    private const array TESTS = ['defined', 'empty', 'null', 'none', 'even', 'odd', 'iterable', 'same as', 'divisible by'];

    /** The functions a theme may use. Templates get arrays only, so no method or property is allowed. */
    private const array FUNCTIONS = ['cms_head', 'content', 'asset', 'media', 'url', 'pages', 'csrf_token', 'subscribe_form', 'parent', 'block', 'range'];

    public function __construct(
        private ThemeSourceRepositoryContract $sources,
        private ThemeServiceContract $themes,
    ) {}

    /**
     * The Twig name of a source, such as `layouts/default`.
     */
    public static function templateName(ThemeSourceTypeEnum $type, string $name): string
    {
        return $type->folder().'/'.$name;
    }

    /**
     * Renders a layout or template of the theme, for example `templates/home`.
     *
     * @param  array<string, mixed>  $context  Plain values only: the sandbox allows no object methods or properties
     * @param  list<ThemeSource>  $overrides  Unsaved bodies a preview shows in place of the saved sources
     */
    public function render(ThemeManifest $theme, string $template, string $locale, array $context, array $overrides = []): string
    {
        // ponytail: one query for all source bodies on each render; cache them with the registry if it shows in profiles.
        $sources = $this->withOverrides($this->sources->forThemeSlug($theme->slug), $overrides);

        return $this->environment($theme, $sources, $locale, $this->themes->tokensFor($theme), $overrides)->render($template, $context);
    }

    /**
     * Parses and loads a layout, partial or template body as the theme would, without rendering it. A syntax error,
     * an unknown function or a tag, filter or function the sandbox refuses throws. A missing layout or partial is
     * found only when the page renders.
     *
     * @throws Error
     */
    public function compile(ThemeManifest $theme, ThemeSourceTypeEnum $type, string $name, string $body): void
    {
        $candidate = new ThemeSource(['type' => $type, 'name' => $name, 'locale' => null, 'body' => $body]);
        $sources = $this->withOverrides($this->sources->forThemeSlug($theme->slug), [$candidate]);

        $this->environment($theme, $sources, (string) config('app.fallback_locale'), $this->themes->tokensFor($theme))->load(self::templateName($type, $name))
            ->unwrap()
            ->ensureSecurityChecked();
    }

    /**
     * Compiles every layout, partial and template of a package that is not saved yet, against the package's own
     * sources. The first file that fails throws, with its package path and line.
     *
     * @throws InvalidThemeException
     */
    public function compilePackage(ThemePackage $package): void
    {
        $sources = collect($package->sources)->map(fn (array $source): ThemeSource => new ThemeSource($source));
        $theme = new ThemeManifest($package->slug, $package->name, $package->version, $package->description, $package->author, false, $package->settings);
        $environment = $this->environment($theme, $sources, (string) config('app.fallback_locale'), []);

        foreach ($sources->filter(fn (ThemeSource $source): bool => $source->type->isTwig()) as $source) {
            try {
                $environment->load(self::templateName($source->type, $source->name))->unwrap()->ensureSecurityChecked();
            } catch (Error $error) {
                throw new InvalidThemeException(ThemeZip::entryName($source->type, $source->name, null).': '.__('theme.errors.twig', ['line' => $error->getTemplateLine(), 'message' => $error->getRawMessage()]), previous: $error);
            }
        }
    }

    /**
     * The saved sources with each override in place of the source of the same type, name and locale.
     *
     * @param  Collection<int, ThemeSource>  $sources
     * @param  list<ThemeSource>  $overrides
     * @return Collection<int, ThemeSource>
     */
    private function withOverrides(Collection $sources, array $overrides): Collection
    {
        foreach ($overrides as $override) {
            $sources = $sources
                ->reject(fn (ThemeSource $source): bool => $source->type === $override->type && $source->name === $override->name && $source->locale === $override->locale)
                ->push($override);
        }

        return $sources->values();
    }

    /**
     * @param  Collection<int, ThemeSource>  $sources  Every source of the theme, with its body
     * @param  array<string, string>  $tokens  The theme's CSS custom properties
     * @param  list<ThemeSource>  $overrides  Unsaved bodies; an overridden asset is inlined, because the asset route serves saved bodies only
     */
    private function environment(ThemeManifest $theme, Collection $sources, string $locale, array $tokens, array $overrides = []): Environment
    {
        $templates = $sources
            ->filter(fn (ThemeSource $source): bool => in_array($source->type, [ThemeSourceTypeEnum::Layout, ThemeSourceTypeEnum::Partial, ThemeSourceTypeEnum::Template], true))
            ->mapWithKeys(fn (ThemeSource $source): array => [self::templateName($source->type, $source->name) => $source->body])
            ->all();

        $environment = new Environment(new ArrayLoader($templates), ['autoescape' => 'html', 'cache' => false]);
        $environment->addExtension(new SandboxExtension(new SecurityPolicy(self::TAGS, self::FILTERS, [], [], self::FUNCTIONS, self::TESTS), true));
        $environment->addExtension(app()->make(ThemeTwigExtension::class, [
            'themeSlug' => $theme->slug,
            'locale' => $locale,
            'sources' => $sources,
            'tokens' => $tokens,
            'overrides' => $overrides,
        ]));

        return $environment;
    }
}
