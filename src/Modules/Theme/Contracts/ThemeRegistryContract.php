<?php

namespace Tagler\Modules\Theme\Contracts;

use Tagler\Modules\Theme\Support\ThemeManifest;

interface ThemeRegistryContract
{
    /**
     * Every installed theme, keyed by slug.
     *
     * @return array<string, ThemeManifest>
     */
    public function all(): array;

    public function find(string $slug): ?ThemeManifest;

    /**
     * The active theme, or null when no theme is active.
     */
    public function active(): ?ThemeManifest;

    /**
     * Drops the cache and the public page and post caches. Call it after any write to a theme or its sources.
     */
    public function forget(): void;
}
