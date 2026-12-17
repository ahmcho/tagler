<?php

namespace Tagler\Modules\Theme\Contracts;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Theme\Enums\ThemeAuditEventEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeRevision;
use Tagler\Modules\Theme\Support\ThemeManifest;
use Tagler\Modules\Theme\Support\ThemePackage;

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
     * re-install can be undone. The package strings are saved as `theme.{slug}.*` translations. Saved settings, the
     * active flag and sources the package lacks are kept.
     */
    public function install(ThemePackage $package, ?int $userId = null, ThemeAuditEventEnum $event = ThemeAuditEventEnum::Imported): Theme;

    /**
     * Reads a theme zip, compiles every Twig file and installs it. A theme with the same slug is replaced only when
     * `$replace` is true. A replace first saves the whole theme as a theme revision, so it can be undone. Throws a validation error on `file`
     * for an invalid package and on `replace` for a slug that exists.
     */
    public function import(string $zipPath, bool $replace, ?int $userId = null): Theme;

    /**
     * The whole-theme revisions of a theme, newest first, with their users. A replace and a restore each make one.
     *
     * @return EloquentCollection<int, ThemeRevision>
     */
    public function revisions(string $slug): EloquentCollection;

    /**
     * Puts the whole theme back as the revision saved it: details, settings schema, strings and source files. Strings
     * and sources added after the revision are deleted. The state before the restore is saved as a new revision first,
     * so a restore can be undone. Throws a 404 for a revision of another theme.
     */
    public function restoreRevision(string $slug, int $revisionId, ?int $userId = null): void;

    /**
     * Writes the theme to a temporary zip in the package layout and returns its path. The caller deletes the file.
     */
    public function export(string $slug): string;

    /**
     * Copies a theme, with its sources, strings and saved settings, under a new slug and name. The copy is not active.
     */
    public function duplicate(string $slug, string $newSlug, string $newName, ?int $userId = null): Theme;

    /**
     * Deletes an inactive theme with its sources, revisions and strings, and records who did it. Throws a validation
     * error on `delete` for the active theme.
     */
    public function delete(string $slug, ?int $userId = null): void;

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
