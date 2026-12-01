<?php

namespace App\Modules\Theme\Contracts;

use App\Modules\Theme\Models\ThemeHistory;
use App\Modules\Theme\Support\ThemeManifest;
use Illuminate\Database\Eloquent\Collection;

interface ThemeServiceContract
{
    /**
     * The active theme, or null when none is set or the stored theme is missing or invalid.
     */
    public function activeTheme(): ?ThemeManifest;

    /**
     * The installed theme with this slug. Throws a 404 when it is missing or invalid.
     */
    public function findOrFail(string $slug): ThemeManifest;

    /**
     * Makes a theme the active one and records who did it. Throws a validation error for an unknown slug.
     */
    public function activate(string $slug, ?int $userId = null): ThemeManifest;

    /**
     * The values in use for a theme: saved values where still valid, otherwise the defaults.
     *
     * @return array<string, string>
     */
    public function settingsFor(ThemeManifest $theme): array;

    /**
     * Validates and saves the settings of a theme. Throws a validation error for a value that does not fit its definition.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    public function updateSettings(string $slug, array $values, ?int $userId = null): array;

    /**
     * The CSS custom properties of the active theme, or none when no theme is active.
     *
     * @return array<string, string>
     */
    public function activeTokens(): array;

    /**
     * The CSS custom properties of any installed theme, with its saved values.
     *
     * @return array<string, string>
     */
    public function tokensFor(ThemeManifest $theme): array;

    /**
     * The newest history entries of a theme, newest first.
     *
     * @return Collection<int, ThemeHistory>
     */
    public function history(string $slug): Collection;

    /**
     * The frontend component name for a template key. A theme component is `theme/{slug}/{key}` when the active
     * theme provides the key. Otherwise the fallback is returned.
     */
    public function componentFor(string $templateKey, string $fallback): string;
}
