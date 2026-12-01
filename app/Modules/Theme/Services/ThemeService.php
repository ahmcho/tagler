<?php

namespace App\Modules\Theme\Services;

use App\Modules\Settings\Services\Contracts\SettingServiceContract;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Enums\ThemeHistoryActionEnum;
use App\Modules\Theme\Models\ThemeHistory;
use App\Modules\Theme\Repositories\Contracts\ThemeHistoryRepositoryContract;
use App\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use App\Modules\Theme\Support\ThemeManifest;
use App\Modules\Theme\Support\ThemeSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The active theme is one value in the Settings table, under the key in config `modules.theme.active_setting`.
 * It is the only source of truth for which theme serves the site. Each change of activation or settings adds a history entry.
 */
class ThemeService implements ThemeServiceContract
{
    private const int HISTORY_LIMIT = 10;

    public function __construct(
        private readonly ThemeRegistryContract $registry,
        private readonly SettingServiceContract $settings,
        private readonly ThemeRepositoryContract $themes,
        private readonly ThemeHistoryRepositoryContract $histories,
        private readonly ThemeSettings $themeSettings,
    ) {}

    public function activeTheme(): ?ThemeManifest
    {
        $slug = $this->settings->string((string) config('modules.theme.active_setting'));

        if ($slug === '') {
            return null;
        }

        $theme = $this->registry->find($slug);

        if ($theme === null) {
            Log::warning('The active theme is missing or invalid. The plain views are used.', ['slug' => $slug]);
        }

        return $theme;
    }

    public function findOrFail(string $slug): ThemeManifest
    {
        $theme = $this->registry->find($slug);

        if ($theme === null) {
            throw new NotFoundHttpException;
        }

        return $theme;
    }

    public function activate(string $slug, ?int $userId = null): ThemeManifest
    {
        $theme = $this->registry->find($slug);

        if ($theme === null) {
            throw ValidationException::withMessages([
                'slug' => __('theme.errors.unknown_theme', ['slug' => $slug]),
            ]);
        }

        DB::transaction(function () use ($theme, $userId): void {
            $this->settings->setString((string) config('modules.theme.active_setting'), $theme->slug);
            $this->logHistory($theme, ThemeHistoryActionEnum::Activated, $userId);
        });

        return $theme;
    }

    /**
     * The values in use for a theme: its saved values where still valid, otherwise the defaults.
     *
     * @return array<string, string>
     */
    public function settingsFor(ThemeManifest $theme): array
    {
        return $this->themeSettings->resolve($theme, $this->themes->findBySlug($theme->slug)?->settings);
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
        $theme = $this->findOrFail($slug);
        $clean = $this->themeSettings->validate($theme, $values);

        DB::transaction(function () use ($theme, $clean, $userId): void {
            $row = $this->themes->findBySlug($theme->slug);

            if ($row === null) {
                $this->themes->create([
                    'slug' => $theme->slug,
                    'name' => $theme->name,
                    'version' => $theme->version,
                    'description' => $theme->description,
                    'author' => $theme->author,
                    'settings' => $clean,
                ]);
            } else {
                $this->themes->update($row, ['settings' => $clean]);
            }

            $this->logHistory($theme, ThemeHistoryActionEnum::SettingsUpdated, $userId);
        });

        return $clean;
    }

    /**
     * The CSS custom properties of the active theme, or none when no theme is active.
     *
     * @return array<string, string>
     */
    public function activeTokens(): array
    {
        $theme = $this->activeTheme();

        return $theme === null ? [] : $this->themeSettings->tokens($theme, $this->settingsFor($theme));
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
     * @return Collection<int, ThemeHistory>
     */
    public function history(string $slug): Collection
    {
        return $this->histories->latestForTheme($slug, self::HISTORY_LIMIT);
    }

    public function componentFor(string $templateKey, string $fallback): string
    {
        $theme = $this->activeTheme();

        if ($theme === null || ! $theme->provides($templateKey)) {
            return $fallback;
        }

        return "theme/{$theme->slug}/{$templateKey}";
    }

    private function logHistory(ThemeManifest $theme, ThemeHistoryActionEnum $action, ?int $userId): void
    {
        $this->histories->create([
            'theme_slug' => $theme->slug,
            'version' => $theme->version,
            'action' => $action,
            'user_id' => $userId,
        ]);
    }
}
