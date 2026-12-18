<?php

namespace Tagler\Modules\Theme\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Pages\Support\PublicPageCache;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;

/**
 * The installed themes, read from the database and cached, so a public request does not query the theme tables.
 * Every write to a theme or its sources calls forget().
 */
final class ThemeRegistry implements ThemeRegistryContract
{
    /** Versioned, so a cache written by an older class shape is never read. */
    private const string CACHE_KEY = 'theme.registry.v4';

    public function __construct(
        private readonly ThemeRepositoryContract $themes,
        private readonly PublicPageCache $pageCache,
        private readonly PublicPostCache $postCache,
    ) {}

    /**
     * The cache holds plain arrays, not objects, so it survives class changes and deploys.
     */
    public function all(): array
    {
        $cached = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->themes->allWithSourceNames()
            ->mapWithKeys(fn (Theme $theme): array => [$theme->slug => $this->manifest($theme)->toArray()])
            ->all());

        return array_map(fn (array $theme): ThemeManifest => ThemeManifest::fromArray($theme), $cached);
    }

    public function find(string $slug): ?ThemeManifest
    {
        return $this->all()[$slug] ?? null;
    }

    public function active(): ?ThemeManifest
    {
        foreach ($this->all() as $theme) {
            if ($theme->isActive) {
                return $theme;
            }
        }

        return null;
    }

    /**
     * Also flushes the public page and post caches, so no cached public data outlives a theme change.
     */
    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->pageCache->flushAll();
        $this->postCache->flushAll();
    }

    private function manifest(Theme $theme): ThemeManifest
    {
        /** @var array<string, array{type: string, label: string, default: string, options: array<string, string>}> $settings */
        $settings = collect($theme->settings_schema ?? [])
            ->mapWithKeys(fn (array $definition): array => [$definition['key'] => Arr::except($definition, 'key')])
            ->all();

        return new ThemeManifest(
            slug: $theme->slug,
            name: $theme->name,
            version: $theme->version,
            description: $theme->description,
            author: $theme->author,
            isActive: $theme->is_active,
            settings: $settings,
            settingsValues: $theme->settings_values ?? [],
            sources: array_values($theme->sources
                ->map(fn (ThemeSource $source): string => $source->type->value.'/'.$source->name)
                ->unique()
                ->all()),
        );
    }
}
