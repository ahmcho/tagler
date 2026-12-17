<?php

namespace Tagler\Modules\Theme\Support;

use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;

/**
 * A theme package read from a folder in the package layout, ready to install. Nothing in it has been executed.
 */
final readonly class ThemePackage
{
    /**
     * @param  array<string, array{type: string, label: string, default: string, options: array<string, string>}>  $settings  Setting key => definition
     * @param  list<array{type: ThemeSourceTypeEnum, name: string, locale: string|null, body: string}>  $sources
     * @param  array<string, array<string, string>>  $translations  Locale => flat key => string, read as `theme.{slug}.{key}`
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $version,
        public ?string $description,
        public ?string $author,
        public array $settings,
        public array $sources,
        public array $translations = [],
    ) {}
}
