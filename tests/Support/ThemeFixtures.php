<?php

namespace Tests\Support;

use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Support\ThemePackageReader;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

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
        return self::installFolder(app_path('Modules/Theme/themes/default'));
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
