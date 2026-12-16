<?php

namespace App\Modules\Theme\Services;

use App\Modules\Auth\Models\ActivityLog;
use App\Modules\Auth\Repositories\Contracts\ActivityLogRepositoryContract;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Contracts\ThemeSourceServiceContract;
use App\Modules\Theme\Enums\ThemeAuditEventEnum;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use App\Modules\Theme\Support\ThemeAudit;
use App\Modules\Theme\Support\ThemeManifest;
use App\Modules\Theme\Support\ThemePackage;
use App\Modules\Theme\Support\ThemeSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The installed themes live in the database. The row marked `is_active` serves the site. Each install, activation
 * and settings change writes an activity log entry with the theme as subject.
 */
class ThemeService implements ThemeServiceContract
{
    private const int HISTORY_LIMIT = 10;

    public function __construct(
        private readonly ThemeRegistryContract $registry,
        private readonly ThemeRepositoryContract $themes,
        private readonly ThemeSourceServiceContract $sources,
        private readonly ActivityLogRepositoryContract $activityLogs,
        private readonly ThemeSettings $themeSettings,
        private readonly ThemeAudit $audit,
    ) {}

    public function activeTheme(): ?ThemeManifest
    {
        return $this->registry->active();
    }

    public function findOrFail(string $slug): ThemeManifest
    {
        $theme = $this->registry->find($slug);

        if ($theme === null) {
            throw new NotFoundHttpException;
        }

        return $theme;
    }

    public function modelOrFail(string $slug): Theme
    {
        return $this->themes->findBySlug($slug) ?? throw new NotFoundHttpException;
    }

    public function install(ThemePackage $package, ?int $userId = null): Theme
    {
        $theme = DB::transaction(function () use ($package, $userId): Theme {
            $attributes = [
                'name' => $package->name,
                'version' => $package->version,
                'description' => $package->description,
                'author' => $package->author,
                'settings_schema' => array_map(
                    fn (string $key, array $definition): array => ['key' => $key, ...$definition],
                    array_keys($package->settings),
                    $package->settings,
                ),
            ];

            $theme = $this->themes->findBySlug($package->slug);

            /** @var Theme $theme */
            $theme = $theme === null
                ? $this->themes->create(['slug' => $package->slug, ...$attributes])
                : $this->themes->update($theme, $attributes);

            foreach ($package->sources as $source) {
                $this->sources->save($theme, $source['type'], $source['name'], $source['locale'], $source['body'], $userId, log: false);
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Imported, $userId);

            return $theme;
        });

        $this->registry->forget();

        return $theme;
    }

    public function activate(string $slug, ?int $userId = null): ThemeManifest
    {
        $theme = $this->themes->findBySlug($slug);

        if ($theme === null) {
            throw ValidationException::withMessages([
                'slug' => __('theme.errors.unknown_theme', ['slug' => $slug]),
            ]);
        }

        DB::transaction(function () use ($theme, $userId): void {
            $this->themes->activate($theme);
            $this->audit->log($theme, ThemeAuditEventEnum::Activated, $userId);
        });

        $this->registry->forget();

        return $this->findOrFail($slug);
    }

    /**
     * The values in use for a theme: its saved values where still valid, otherwise the defaults.
     *
     * @return array<string, string>
     */
    public function settingsFor(ThemeManifest $theme): array
    {
        return $this->themeSettings->resolve($theme, $theme->settingsValues);
    }

    /**
     * Validates and saves the values of a theme. Keys that the theme does not define are rejected.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    public function updateSettings(string $slug, array $values, ?int $userId = null): array
    {
        $clean = $this->themeSettings->validate($this->findOrFail($slug), $values);

        DB::transaction(function () use ($slug, $clean, $userId): void {
            /** @var Theme $theme */
            $theme = $this->themes->findBySlug($slug);

            $this->themes->update($theme, ['settings_values' => $clean]);
            $this->audit->log($theme, ThemeAuditEventEnum::SettingsUpdated, $userId);
        });

        $this->registry->forget();

        return $clean;
    }

    public function updateDetails(string $slug, string $name, ?string $description, ?int $userId = null): void
    {
        $theme = $this->modelOrFail($slug);

        DB::transaction(function () use ($theme, $name, $description, $userId): void {
            $this->themes->update($theme, ['name' => $name, 'description' => $description]);
            $this->audit->log($theme, ThemeAuditEventEnum::DetailsUpdated, $userId);
        });

        $this->registry->forget();
    }

    /**
     * The CSS custom properties of the active theme, or none when no theme is active.
     *
     * @return array<string, string>
     */
    public function activeTokens(): array
    {
        $theme = $this->activeTheme();

        return $theme === null ? [] : $this->tokensFor($theme);
    }

    /**
     * The CSS custom properties of any installed theme, with its saved values. Used by the preview.
     *
     * @return array<string, string>
     */
    public function tokensFor(ThemeManifest $theme): array
    {
        return $this->themeSettings->tokens($theme, $this->settingsFor($theme));
    }

    /**
     * @return Collection<int, ActivityLog>
     */
    public function history(string $slug): Collection
    {
        $theme = $this->themes->findBySlug($slug);

        if ($theme === null) {
            return new Collection;
        }

        return $this->activityLogs
            ->getAllPaginated(['subject_type' => $theme->getMorphClass(), 'subject_id' => $theme->id], self::HISTORY_LIMIT)
            ->getCollection();
    }

    public function componentFor(string $templateKey, string $fallback): string
    {
        $theme = $this->activeTheme();

        if ($theme === null || ! $theme->provides($templateKey)) {
            return $fallback;
        }

        return "theme/{$theme->slug}/{$templateKey}";
    }
}
