<?php

namespace Tagler\Modules\Theme\Support;

use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;

/**
 * One installed theme as the registry caches it: the row data and the names of its sources, without bodies.
 */
final readonly class ThemeManifest
{
    /**
     * The React template keys that still render the public site, and the source each one needs.
     * ponytail: bridge until the React public path is removed; then delete it with provides() and reactTemplates().
     *
     * @var array<string, array{0: ThemeSourceTypeEnum, 1: string}>
     */
    private const array REACT_TEMPLATES = [
        'home' => [ThemeSourceTypeEnum::Template, 'home'],
        'page' => [ThemeSourceTypeEnum::Layout, 'default'],
        'not-found' => [ThemeSourceTypeEnum::Template, '404'],
        'blog.index' => [ThemeSourceTypeEnum::Template, 'blog-index'],
        'blog.post' => [ThemeSourceTypeEnum::Template, 'blog-post'],
    ];

    /**
     * @param  array<string, array{type: string, label: string, default: string, options: array<string, string>}>  $settings  Setting key => definition
     * @param  array<string, string>  $settingsValues  Stored setting values, not yet checked
     * @param  list<string>  $sources  Source keys such as `layout/default`, without locale
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $version,
        public ?string $description,
        public ?string $author,
        public bool $isActive,
        public array $settings = [],
        public array $settingsValues = [],
        public array $sources = [],
    ) {}

    public function has(ThemeSourceTypeEnum $type, string $name): bool
    {
        return in_array($type->value.'/'.$name, $this->sources, true);
    }

    /**
     * The names of the theme's sources of one type, such as `default` and `blank` for layouts.
     *
     * @return list<string>
     */
    public function names(ThemeSourceTypeEnum $type): array
    {
        $prefix = $type->value.'/';

        return array_values(array_map(
            fn (string $source): string => substr($source, strlen($prefix)),
            array_filter($this->sources, fn (string $source): bool => str_starts_with($source, $prefix)),
        ));
    }

    /**
     * Whether the theme has the source behind a React template key.
     */
    public function provides(string $templateKey): bool
    {
        $source = self::REACT_TEMPLATES[$templateKey] ?? null;

        return $source !== null && $this->has(...$source);
    }

    /**
     * @return list<string>
     */
    public function reactTemplates(): array
    {
        return array_values(array_filter(array_keys(self::REACT_TEMPLATES), $this->provides(...)));
    }

    /**
     * @return array{slug: string, name: string, version: string, description: string|null, author: string|null, isActive: bool, settings: array<string, array{type: string, label: string, default: string, options: array<string, string>}>, settingsValues: array<string, string>, sources: list<string>}
     */
    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'version' => $this->version,
            'description' => $this->description,
            'author' => $this->author,
            'isActive' => $this->isActive,
            'settings' => $this->settings,
            'settingsValues' => $this->settingsValues,
            'sources' => $this->sources,
        ];
    }

    /**
     * @param  array{slug: string, name: string, version: string, description: string|null, author: string|null, isActive: bool, settings: array<string, array{type: string, label: string, default: string, options: array<string, string>}>, settingsValues: array<string, string>, sources: list<string>}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(...$data);
    }
}
