<?php

namespace App\Modules\Theme\Contracts;

use App\Modules\Auth\Models\ActivityLog;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Support\ThemeManifest;
use App\Modules\Theme\Support\ThemePackage;
use Illuminate\Support\Collection;

interface ThemeServiceContract
{
    /**
     * The active theme, or null when no theme is active.
     */
    public function activeTheme(): ?ThemeManifest;

    /**
     * The installed theme with this slug. Throws a 404 when it is missing.
     */
    public function findOrFail(string $slug): ThemeManifest;

    /**
     * The theme row with this slug. Throws a 404 when it is missing.
     */
    public function modelOrFail(string $slug): Theme;

    /**
     * Creates or updates the theme from a package and writes each source. A changed source keeps a revision, so a
     * re-install can be undone. Saved settings, the active flag and sources the package lacks are kept.
     */
    public function install(ThemePackage $package, ?int $userId = null): Theme;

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
     * Saves the name and description of a theme and records who did it.
     */
    public function updateDetails(string $slug, string $name, ?string $description, ?int $userId = null): void;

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
     * The newest activity log entries of a theme, newest first, with their causers.
     *
     * @return Collection<int, ActivityLog>
     */
    public function history(string $slug): Collection;

    /**
     * The frontend component name for a template key. A theme component is `theme/{slug}/{key}` when the active
     * theme provides the key. Otherwise the fallback is returned.
     */
    public function componentFor(string $templateKey, string $fallback): string;
}
