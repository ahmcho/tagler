<?php

namespace Tagler\Modules\Theme\Services;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Repositories\Contracts\ActivityLogRepositoryContract;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeAuditEventEnum;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Exceptions\InvalidThemeException;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeRevision;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeRevisionRepositoryContract;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeSourceRepositoryContract;
use Tagler\Modules\Theme\Support\ThemeAudit;
use Tagler\Modules\Theme\Support\ThemeManifest;
use Tagler\Modules\Theme\Support\ThemePackage;
use Tagler\Modules\Theme\Support\ThemeRenderer;
use Tagler\Modules\Theme\Support\ThemeSettings;
use Tagler\Modules\Theme\Support\ThemeZip;
use Tagler\Modules\Translation\Models\Translation;
use Tagler\Modules\Translation\Repositories\Contracts\TranslationRepositoryContract;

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
        private readonly ThemeSourceRepositoryContract $sourceRows,
        private readonly TranslationRepositoryContract $translations,
        private readonly ThemeZip $zip,
        private readonly ThemeRevisionRepositoryContract $revisions,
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

    public function install(ThemePackage $package, ?int $userId = null, ThemeAuditEventEnum $event = ThemeAuditEventEnum::Imported): Theme
    {
        $theme = DB::transaction(function () use ($package, $userId, $event): Theme {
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

            foreach ($package->translations as $locale => $strings) {
                foreach ($strings as $key => $value) {
                    $this->translations->updateOrCreate(
                        ['lang' => $locale, 'group' => 'theme', 'key' => "{$package->slug}.{$key}"],
                        ['value' => $value],
                    );
                }
            }

            $this->audit->log($theme, $event, $userId);

            return $theme;
        });

        $this->registry->forget();

        return $theme;
    }

    public function import(string $zipPath, bool $replace, ?int $userId = null): Theme
    {
        try {
            $package = $this->zip->read($zipPath);

            if (! $replace && $this->themes->findBySlug($package->slug) !== null) {
                throw ValidationException::withMessages([
                    'replace' => __('theme.errors.import_exists', ['slug' => $package->slug]),
                ]);
            }

            // Resolved here, not injected: ThemeRenderer depends on this service for theme tokens.
            app(ThemeRenderer::class)->compilePackage($package);
        } catch (InvalidThemeException $exception) {
            throw ValidationException::withMessages([
                'file' => __('theme.errors.import_invalid', ['reason' => $exception->getMessage()]),
            ]);
        }

        $theme = DB::transaction(function () use ($package, $userId): Theme {
            $existing = $this->themes->findBySlug($package->slug);

            if ($existing !== null) {
                $this->recordRevision($existing, $userId);
            }

            return $this->install($package, $userId);
        });

        // install() flushes inside this transaction, so flush again after the commit.
        $this->registry->forget();

        return $theme;
    }

    public function revisions(string $slug): EloquentCollection
    {
        return $this->revisions->forTheme($this->modelOrFail($slug));
    }

    public function restoreRevision(string $slug, int $revisionId, ?int $userId = null): void
    {
        $theme = $this->modelOrFail($slug);
        $revision = $this->revisions->findForTheme($theme, $revisionId) ?? throw new NotFoundHttpException;

        DB::transaction(function () use ($theme, $revision, $userId): void {
            $this->recordRevision($theme, $userId);

            $snapshot = $revision->snapshot;
            $this->themes->update($theme, Arr::only($snapshot, ['name', 'version', 'description', 'author', 'settings_schema']));

            $keptStrings = [];

            foreach ($snapshot['translations'] as $locale => $strings) {
                foreach ($strings as $key => $value) {
                    $this->translations->updateOrCreate(['lang' => $locale, 'group' => 'theme', 'key' => "{$theme->slug}.{$key}"], ['value' => $value]);
                    $keptStrings["{$locale}|{$theme->slug}.{$key}"] = true;
                }
            }

            foreach ($this->themeStrings($theme) as $row) {
                if (! isset($keptStrings["{$row->lang}|{$row->key}"])) {
                    $this->translations->deleteById($row);
                }
            }

            $keptSources = [];

            foreach ($snapshot['sources'] as $source) {
                $saved = $this->sources->save($theme, ThemeSourceTypeEnum::from($source['type']), $source['name'], $source['locale'], $source['body'], $userId, log: false);
                $keptSources[$saved->id] = true;
            }

            foreach ($this->sourceRows->forThemeSlug($theme->slug) as $source) {
                if (! isset($keptSources[$source->id])) {
                    $this->sourceRows->deleteById($source->id);
                }
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Restored, $userId, ['revision_id' => $revision->id]);
        });

        $this->registry->forget();
    }

    public function export(string $slug): string
    {
        return $this->zip->write($this->packageOf($slug));
    }

    public function duplicate(string $slug, string $newSlug, string $newName, ?int $userId = null): Theme
    {
        $original = $this->modelOrFail($slug);
        $package = $this->packageOf($slug);

        $theme = DB::transaction(function () use ($original, $package, $newSlug, $newName, $userId): Theme {
            $copy = new ThemePackage($newSlug, $newName, $package->version, $package->description, $package->author, $package->settings, $package->sources, $package->translations);
            $theme = $this->install($copy, $userId, ThemeAuditEventEnum::Duplicated);

            /** @var Theme */
            return $this->themes->update($theme, ['settings_values' => $original->settings_values]);
        });

        $this->registry->forget();

        return $theme;
    }

    public function delete(string $slug, ?int $userId = null): void
    {
        $theme = $this->modelOrFail($slug);

        if ($theme->is_active) {
            throw ValidationException::withMessages([
                'delete' => __('theme.errors.delete_active', ['name' => $theme->name]),
            ]);
        }

        DB::transaction(function () use ($theme, $userId): void {
            foreach ($this->themeStrings($theme) as $row) {
                $this->translations->deleteById($row);
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Deleted, $userId);
            $this->themes->deleteById($theme);
        });

        $this->registry->forget();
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

    /**
     * Saves the whole theme as it is now: details, settings schema, its strings in the database and every source.
     */
    private function recordRevision(Theme $theme, ?int $userId): ThemeRevision
    {
        $translations = [];

        foreach ($this->themeStrings($theme) as $row) {
            $translations[$row->lang][substr($row->key, strlen($theme->slug) + 1)] = $row->value;
        }

        /** @var ThemeRevision $revision */
        $revision = $this->revisions->create([
            'theme_id' => $theme->id,
            'user_id' => $userId,
            'snapshot' => [
                ...$theme->only(['name', 'version', 'description', 'author', 'settings_schema']),
                'translations' => $translations,
                'sources' => $this->sourceRows->forThemeSlug($theme->slug)
                    ->map(fn (ThemeSource $source): array => ['type' => $source->type->value, 'name' => $source->name, 'locale' => $source->locale, 'body' => $source->body])
                    ->values()
                    ->all(),
            ],
        ]);

        $this->revisions->pruneForTheme($theme, (int) config('modules.theme.revisions.keep'));

        return $revision;
    }

    /**
     * The database rows of the theme's strings, `theme.{slug}.*`, in every locale.
     *
     * @return EloquentCollection<int, Translation>
     */
    private function themeStrings(Theme $theme): EloquentCollection
    {
        return $this->translations->findByKeyPrefix('theme', $theme->slug.'.');
    }

    /**
     * The installed theme as a package: its row, every source and its strings in each locale. A string comes from
     * the database where an editor changed it, otherwise from the lang file. No locale falls back to another.
     */
    private function packageOf(string $slug): ThemePackage
    {
        $theme = $this->findOrFail($slug);
        $translations = [];

        foreach (config('app.supported_locales') as $locale) {
            $strings = app('translator')->get("theme.{$slug}", [], $locale['code'], false);

            if (is_array($strings) && $strings !== []) {
                $translations[$locale['code']] = array_map(strval(...), Arr::dot($strings));
            }
        }

        return new ThemePackage(
            slug: $theme->slug,
            name: $theme->name,
            version: $theme->version,
            description: $theme->description,
            author: $theme->author,
            settings: $theme->settings,
            sources: $this->sourceRows->forThemeSlug($slug)
                ->map(fn (ThemeSource $source): array => ['type' => $source->type, 'name' => $source->name, 'locale' => $source->locale, 'body' => $source->body])
                ->values()
                ->all(),
            translations: $translations,
        );
    }
}
