<?php

namespace Tests\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Support\PublicThemeView;
use Tagler\Modules\Theme\Support\ThemePackageReader;

/**
 * Writes theme packages into a temporary folder and installs them for tests. The manifest is written as given, so
 * tests can break it on purpose.
 */
final class ThemeFixtures
{
    /**
     * A new empty theme root. Call `remove()` when the test ends.
     */
    public static function root(): string
    {
        $root = storage_path('framework/testing/themes-'.Str::lower(Str::random(10)));

        File::makeDirectory($root, 0755, true);

        return $root;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function manifest(string $slug, array $overrides = []): array
    {
        return array_replace([
            'schema_version' => 2,
            'name' => 'Theme '.$slug,
            'slug' => $slug,
            'version' => '1.0.0',
            'requires' => ['tagler' => '^1.0', 'php' => '^8.4'],
        ], $overrides);
    }

    /**
     * Writes one theme folder. Pass null as the manifest to leave out theme.json.
     *
     * @param  array<string, mixed>|null  $manifest
     * @param  array<string, string>  $files  Package path => body
     */
    public static function write(string $root, string $folder, ?array $manifest, array $files = ['templates/home.twig' => '<h1>{{ page.title }}</h1>']): string
    {
        $path = $root.'/'.$folder;

        File::makeDirectory($path, 0755, true);

        if ($manifest !== null) {
            File::put($path.'/theme.json', json_encode($manifest, JSON_PRETTY_PRINT));
        }

        foreach ($files as $file => $body) {
            File::ensureDirectoryExists(dirname($path.'/'.$file));
            File::put($path.'/'.$file, $body);
        }

        return $path;
    }

    /**
     * Writes a valid package with the given files and installs it.
     *
     * @param  array<string, string>  $files  Package path => body
     */
    public static function install(string $root, string $slug, array $files = ['templates/home.twig' => '<h1>{{ page.title }}</h1>']): Theme
    {
        return self::installFolder(self::write($root, $slug, self::manifest($slug), $files));
    }

    /**
     * Installs the bundled default theme package.
     */
    public static function installDefault(): Theme
    {
        return self::installFolder(base_path('src/Modules/Theme/themes/default'));
    }

    /**
     * Installs and activates the bundled default theme. Public pages need an active theme.
     */
    public static function activateDefault(): Theme
    {
        $theme = self::installDefault();
        app(ThemeServiceContract::class)->activate($theme->slug);

        return $theme;
    }

    /**
     * Installs and activates a theme whose layout and templates print their Twig context as JSON. Read it with
     * `context()`.
     */
    public static function activateProbe(): Theme
    {
        $root = self::root();
        $probe = '{{ _context|json_encode|raw }}';
        $theme = self::install($root, 'probe', [
            'layouts/default.twig' => $probe,
            ...array_fill_keys(array_map(fn (string $key): string => "templates/{$key}.twig", PublicThemeView::TEMPLATES), $probe),
        ]);
        self::remove($root);
        app(ThemeServiceContract::class)->activate($theme->slug);

        return $theme;
    }

    /**
     * The Twig context of a response from the probe theme.
     *
     * @return array<string, mixed>
     */
    public static function context(TestResponse $response): array
    {
        return json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function remove(string $root): void
    {
        File::deleteDirectory($root);
    }

    private static function installFolder(string $folder): Theme
    {
        return app(ThemeServiceContract::class)->install(app(ThemePackageReader::class)->read($folder));
    }
}
