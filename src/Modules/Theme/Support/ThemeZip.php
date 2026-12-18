<?php

namespace Tagler\Modules\Theme\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Exceptions\InvalidThemeException;
use ZipArchive;

/**
 * Reads a theme package from a zip and writes one to a zip, in the layout ThemePackageReader reads. The zip holds
 * the package files at its root, with no wrapper folder.
 */
final readonly class ThemeZip
{
    private const int MAX_ENTRIES = 1000;

    /** The total unpacked size, so a small zip cannot unpack into a very large one. */
    private const int MAX_UNPACKED_BYTES = 20971520;

    /** The paths a zip may hold. ThemePackageReader checks each file name inside these folders. */
    private const string ENTRY_PATTERN = '#^(theme\.json|lang/[^/]+|(layouts|partials|templates|content|assets)/.+)$#';

    public function __construct(private ThemePackageReader $reader) {}

    /**
     * Checks every entry name and size before it unpacks anything, then reads the package from a temporary folder.
     * Each file is written by hand, so no entry can be a link or land outside that folder.
     *
     * @throws InvalidThemeException
     */
    public function read(string $zipPath): ThemePackage
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new InvalidThemeException(__('theme.package.zip_invalid'));
        }

        $folder = sys_get_temp_dir().'/theme-import-'.Str::uuid();

        try {
            $files = $this->entries($zip);
            $slug = $this->slug($zip);

            foreach ($files as $index => $name) {
                $path = $folder.'/'.$slug.'/'.$name;
                File::ensureDirectoryExists(dirname($path));
                File::put($path, (string) $zip->getFromIndex($index));
            }

            return $this->reader->read($folder.'/'.$slug);
        } finally {
            $zip->close();
            File::deleteDirectory($folder);
        }
    }

    /**
     * Writes the package to a temporary zip file and returns its path. The caller deletes the file.
     */
    public function write(ThemePackage $package): string
    {
        $path = sys_get_temp_dir().'/theme-export-'.Str::uuid().'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL);

        $zip->addFromString('theme.json', json_encode($this->manifest($package), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

        foreach ($package->sources as $source) {
            $zip->addFromString(self::entryName($source['type'], $source['name'], $source['locale']), $source['body']);
        }

        foreach ($package->translations as $locale => $strings) {
            $zip->addFromString("lang/{$locale}.json", json_encode($strings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
        }

        $zip->close();

        return $path;
    }

    /**
     * The package path of a source, such as `layouts/default.twig` or `content/intro.en.html`.
     */
    public static function entryName(ThemeSourceTypeEnum $type, string $name, ?string $locale): string
    {
        return $type->folder().'/'.match ($type) {
            ThemeSourceTypeEnum::Content => "{$name}.{$locale}.html",
            ThemeSourceTypeEnum::Asset => $name,
            default => "{$name}.twig",
        };
    }

    /**
     * The file entries by index. Folder entries are skipped.
     *
     * @return array<int, string>
     *
     * @throws InvalidThemeException
     */
    private function entries(ZipArchive $zip): array
    {
        if ($zip->numFiles > self::MAX_ENTRIES) {
            throw new InvalidThemeException(__('theme.package.too_many_entries', ['count' => self::MAX_ENTRIES]));
        }

        $files = [];
        $size = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = (array) $zip->statIndex($index);
            $name = (string) ($stat['name'] ?? '');
            $size += (int) ($stat['size'] ?? 0);

            if (str_ends_with($name, '/')) {
                continue;
            }

            if (preg_match(self::ENTRY_PATTERN, $name) !== 1 || in_array('..', explode('/', $name), true) || str_contains($name, '\\')) {
                throw new InvalidThemeException(__('theme.package.file_not_allowed', ['file' => $name]));
            }

            $files[$index] = $name;
        }

        if ($size > self::MAX_UNPACKED_BYTES) {
            throw new InvalidThemeException(__('theme.package.unpacked_too_large', ['bytes' => self::MAX_UNPACKED_BYTES]));
        }

        return $files;
    }

    /**
     * The slug from theme.json, checked before it becomes a folder name. The reader checks the rest of the manifest.
     *
     * @throws InvalidThemeException
     */
    private function slug(ZipArchive $zip): string
    {
        $manifest = json_decode((string) $zip->getFromName('theme.json'), true);
        $slug = is_array($manifest) ? ($manifest['slug'] ?? null) : null;

        if (! is_string($slug) || preg_match('/^[a-z][a-z0-9-]{1,39}$/', $slug) !== 1) {
            throw new InvalidThemeException(__('theme.package.slug_missing'));
        }

        return $slug;
    }

    /**
     * The theme.json of a package. An option list is left out where it is empty, because the schema refuses one on a
     * color or font setting.
     *
     * @return array<string, mixed>
     */
    private function manifest(ThemePackage $package): array
    {
        $version = explode('.', (string) config('modules.theme.tagler_version'));

        return array_filter([
            'schema_version' => 2,
            'name' => $package->name,
            'slug' => $package->slug,
            'version' => $package->version,
            'description' => $package->description,
            'author' => $package->author,
            'requires' => [
                'tagler' => '^'.$version[0].'.'.($version[1] ?? '0'),
                'php' => '^'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION,
            ],
            'settings' => (object) array_map(
                fn (array $definition): array => array_filter($definition, fn (mixed $value, string $key): bool => $key !== 'options' || $value !== [], ARRAY_FILTER_USE_BOTH),
                $package->settings,
            ),
        ], fn (mixed $value): bool => $value !== null);
    }
}
