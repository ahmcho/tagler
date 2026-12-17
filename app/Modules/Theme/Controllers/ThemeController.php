<?php

namespace App\Modules\Theme\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\ActivityLog;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Enums\ThemeAuditEventEnum;
use App\Modules\Theme\Enums\ThemeFontEnum;
use App\Modules\Theme\Models\ThemeRevision;
use App\Modules\Theme\Requests\ThemeDetailsRequest;
use App\Modules\Theme\Requests\ThemeDuplicateRequest;
use App\Modules\Theme\Requests\ThemeImportRequest;
use App\Modules\Theme\Requests\ThemeSettingsRequest;
use App\Modules\Theme\Support\ThemeManifest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ThemeController extends Controller
{
    public function __construct(
        private readonly ThemeRegistryContract $registry,
        private readonly ThemeServiceContract $themes,
    ) {}

    public function index(): Response
    {
        $active = $this->themes->activeTheme();

        return Inertia::render('themes/index', [
            'themes' => collect($this->registry->all())
                ->map(fn (ThemeManifest $theme): array => [
                    'slug' => $theme->slug,
                    'name' => $theme->name,
                    'version' => $theme->version,
                    'description' => $theme->description,
                    'author' => $theme->author,
                    'templates' => $theme->reactTemplates(),
                    'active' => $active?->slug === $theme->slug,
                ])
                ->values()
                ->all(),
            'status' => session('status'),
        ]);
    }

    public function settings(string $slug): Response
    {
        $theme = $this->themes->findOrFail($slug);

        return Inertia::render('themes/settings', [
            'theme' => [
                'slug' => $theme->slug,
                'name' => $theme->name,
                'version' => $theme->version,
                'description' => $theme->description,
                'author' => $theme->author,
                'active' => $this->themes->activeTheme()?->slug === $theme->slug,
            ],
            'fields' => collect($theme->settings)
                ->map(fn (array $definition, string $key): array => [
                    'key' => $key,
                    'type' => $definition['type'],
                    'label' => $definition['label'],
                    'default' => $definition['default'],
                    'options' => collect($definition['options'])
                        ->map(fn (string $value, string $option): array => ['value' => $option, 'label' => $option])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
            'values' => $this->themes->settingsFor($theme),
            'font_labels' => collect(ThemeFontEnum::cases())
                ->mapWithKeys(fn (ThemeFontEnum $font): array => [$font->value => $font->label()])
                ->all(),
            'history' => $this->themes->history($slug)
                ->map(fn (ActivityLog $entry): array => [
                    'action' => ThemeAuditEventEnum::tryFrom((string) $entry->event)?->label() ?? (string) $entry->event,
                    'source' => $entry->properties->get('source'),
                    'version' => (string) $entry->properties->get('version'),
                    'user' => $entry->causer?->name,
                    'created_at' => $entry->created_at->format('Y-m-d H:i'),
                ])
                ->values()
                ->all(),
            'revisions' => $this->themes->revisions($slug)
                ->map(fn (ThemeRevision $revision): array => [
                    'id' => $revision->id,
                    'version' => (string) $revision->getAttribute('version'),
                    'user' => $revision->user?->name,
                    'created_at' => $revision->created_at->format('Y-m-d H:i'),
                ])
                ->values()
                ->all(),
            'status' => session('status'),
        ]);
    }

    public function restoreRevision(Request $request, string $slug, int $revision): RedirectResponse
    {
        $this->themes->restoreRevision($slug, $revision, $request->user()?->id);

        return redirect()->route('themes.settings', $slug)->with('status', __('theme.messages.theme_restored'));
    }

    public function updateSettings(ThemeSettingsRequest $request, string $slug): RedirectResponse
    {
        $this->themes->updateSettings($slug, $request->validated('values'), $request->user()?->id);

        return redirect()->route('themes.settings', $slug)->with('status', __('theme.messages.settings_saved'));
    }

    public function update(ThemeDetailsRequest $request, string $slug): RedirectResponse
    {
        $payload = $request->validated();

        $this->themes->updateDetails($slug, $payload['name'], $payload['description'] ?? null, $request->user()?->id);

        return redirect()->route('themes.settings', $slug)->with('status', __('theme.messages.details_saved'));
    }

    public function activate(string $slug, Request $request): RedirectResponse
    {
        $theme = $this->themes->activate($slug, $request->user()?->id);

        return redirect()->route('themes.index')->with('status', __('theme.messages.activated', ['name' => $theme->name]));
    }

    public function import(ThemeImportRequest $request): RedirectResponse
    {
        $theme = $this->themes->import($request->file('file')->getRealPath(), $request->boolean('replace'), $request->user()?->id);

        return redirect()->route('themes.index')->with('status', __('theme.messages.imported', ['name' => $theme->name]));
    }

    public function export(string $slug): BinaryFileResponse
    {
        return response()->download($this->themes->export($slug), "theme-{$slug}.zip")->deleteFileAfterSend();
    }

    public function duplicate(ThemeDuplicateRequest $request, string $slug): RedirectResponse
    {
        $payload = $request->validated();

        $theme = $this->themes->duplicate($slug, $payload['slug'], $payload['name'], $request->user()?->id);

        return redirect()->route('themes.index')->with('status', __('theme.messages.duplicated', ['name' => $theme->name]));
    }
}
