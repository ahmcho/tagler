<?php

namespace App\Modules\Theme\Support;

use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Theme\Enums\ThemeFontEnum;
use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use App\Modules\Theme\Exceptions\InvalidThemeException;
use JsonException;
use Opis\JsonSchema\Validator;
use SplFileInfo;
use Symfony\Component\Finder\Finder;

/**
 * Reads and checks one theme folder in the package layout:
 * `theme.json`, `layouts/*.twig`, `partials/*.twig`, `templates/*.twig`, `content/{name}.{locale}.html` and
 * `assets/**\/*.{css,js}`. It only reads text. It never includes or runs a file, so an untrusted theme cannot
 * execute code while it is read. Links are rejected. Other folders are ignored.
 */
final class ThemePackageReader
{
    private const string SCHEMA_PATH = __DIR__.'/../config/theme-manifest.schema.json';

    private const int MAX_MANIFEST_BYTES = 65536;

    private const int MAX_SOURCE_BYTES = 524288;

    private const string NAME_PATTERN = '[a-z0-9][a-z0-9_-]{0,99}';

    /**
     * An asset name: a path of up to three folders that ends in `.css` or `.js`, such as `css/theme.css`.
     */
    public const string ASSET_NAME_PATTERN = '(?:'.self::NAME_PATTERN.'/){0,3}'.self::NAME_PATTERN.'\.(?:css|js)';

    /**
     * @throws InvalidThemeException
     */
    public function read(string $folder): ThemePackage
    {
        $json = $this->readFile($folder.'/theme.json', self::MAX_MANIFEST_BYTES);

        $result = (new Validator)->validate($this->decode($json, false), $this->schema());

        if (! $result->isValid()) {
            throw new InvalidThemeException('theme.json is invalid: '.$result->error()?->message());
        }

        /** @var array<string, mixed> $data */
        $data = $this->decode($json, true);

        $slug = (string) $data['slug'];

        if ($slug !== basename($folder)) {
            throw new InvalidThemeException("The slug \"{$slug}\" must equal the folder name \"".basename($folder).'".');
        }

        /** @var array{tagler: string, php: string} $requires */
        $requires = $data['requires'];

        $this->assertTaglerCompatible($requires['tagler']);
        $this->assertPhpCompatible($requires['php']);

        return new ThemePackage(
            slug: $slug,
            name: (string) $data['name'],
            version: (string) $data['version'],
            description: isset($data['description']) ? (string) $data['description'] : null,
            author: isset($data['author']) ? (string) $data['author'] : null,
            settings: $this->settings($data['settings'] ?? []),
            sources: $this->sources($folder),
        );
    }

    /**
     * @return list<array{type: ThemeSourceTypeEnum, name: string, locale: string|null, body: string}>
     *
     * @throws InvalidThemeException
     */
    private function sources(string $folder): array
    {
        $locales = implode('|', array_map(fn (LocaleEnum $locale): string => $locale->value, LocaleEnum::cases()));
        $patterns = [
            ThemeSourceTypeEnum::Layout->value => '#^('.self::NAME_PATTERN.')\.twig$#',
            ThemeSourceTypeEnum::Partial->value => '#^('.self::NAME_PATTERN.')\.twig$#',
            ThemeSourceTypeEnum::Template->value => '#^('.self::NAME_PATTERN.')\.twig$#',
            ThemeSourceTypeEnum::Content->value => '#^('.self::NAME_PATTERN.')\.('.$locales.')\.html$#',
            ThemeSourceTypeEnum::Asset->value => '#^('.self::ASSET_NAME_PATTERN.')$#',
        ];

        $sources = [];

        foreach (ThemeSourceTypeEnum::cases() as $type) {
            $root = $folder.'/'.$type->folder();

            if (! is_dir($root)) {
                continue;
            }

            /** @var SplFileInfo $file */
            foreach ((new Finder)->in($root)->files()->ignoreDotFiles(false)->sortByName() as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());

                if (preg_match($patterns[$type->value], $relative, $match) !== 1) {
                    throw new InvalidThemeException("The file \"{$type->folder()}/{$relative}\" is not allowed in a theme package.");
                }

                $sources[] = [
                    'type' => $type,
                    'name' => $match[1],
                    'locale' => $match[2] ?? null,
                    'body' => $this->readFile($file->getPathname(), self::MAX_SOURCE_BYTES),
                ];
            }
        }

        return $sources;
    }

    /**
     * Reads the setting definitions. A default must be a valid value for its type: a select default must be one of its options, and a font default must be a ThemeFontEnum value.
     *
     * @param  object|array<string, mixed>  $raw
     * @return array<string, array{type: string, label: string, default: string, options: array<string, string>}>
     *
     * @throws InvalidThemeException
     */
    private function settings(object|array $raw): array
    {
        $settings = [];

        foreach ((array) $raw as $key => $definition) {
            $definition = (array) $definition;
            $options = array_map(strval(...), (array) ($definition['options'] ?? []));

            if ($definition['type'] === 'select' && ! array_key_exists((string) $definition['default'], $options)) {
                throw new InvalidThemeException("The default of the setting \"{$key}\" must be one of its options.");
            }

            if ($definition['type'] === 'font' && ThemeFontEnum::tryFrom((string) $definition['default']) === null) {
                throw new InvalidThemeException("The default of the setting \"{$key}\" must be a font the CMS provides.");
            }

            $settings[(string) $key] = [
                'type' => (string) $definition['type'],
                'label' => (string) $definition['label'],
                'default' => (string) $definition['default'],
                'options' => $options,
            ];
        }

        return $settings;
    }

    /**
     * @throws InvalidThemeException
     */
    private function readFile(string $file, int $maxBytes): string
    {
        if (! is_file($file) || is_link($file)) {
            throw new InvalidThemeException('"'.basename($file).'" is missing or is a link.');
        }

        if (filesize($file) > $maxBytes) {
            throw new InvalidThemeException('"'.basename($file)."\" is larger than {$maxBytes} bytes.");
        }

        return (string) file_get_contents($file);
    }

    /**
     * @return ($associative is true ? array<string, mixed> : object)
     *
     * @throws InvalidThemeException
     */
    private function decode(string $json, bool $associative): array|object
    {
        try {
            return json_decode($json, $associative, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidThemeException('theme.json is not valid JSON: '.$exception->getMessage(), previous: $exception);
        }
    }

    private function schema(): object
    {
        return json_decode((string) file_get_contents(self::SCHEMA_PATH), false, 32, JSON_THROW_ON_ERROR);
    }

    /**
     * @throws InvalidThemeException
     */
    private function assertTaglerCompatible(string $constraint): void
    {
        $required = (int) explode('.', ltrim($constraint, '^'))[0];
        $provided = (int) explode('.', (string) config('modules.theme.tagler_version'))[0];

        if ($required !== $provided) {
            throw new InvalidThemeException("The theme requires Tagler {$constraint}. This CMS provides version ".config('modules.theme.tagler_version').'.');
        }
    }

    /**
     * @throws InvalidThemeException
     */
    private function assertPhpCompatible(string $constraint): void
    {
        $minimum = ltrim($constraint, '^');

        if (version_compare(PHP_VERSION, $minimum.'.0', '<')) {
            throw new InvalidThemeException("The theme requires PHP {$constraint}. This server runs PHP ".PHP_VERSION.'.');
        }
    }
}
