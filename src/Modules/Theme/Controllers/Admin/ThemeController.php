<?php

namespace Tagler\Modules\Theme\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeFontEnum;
use Tagler\Modules\Theme\Requests\ThemeDetailsRequest;
use Tagler\Modules\Theme\Requests\ThemeDuplicateRequest;
use Tagler\Modules\Theme\Requests\ThemeImportRequest;
use Tagler\Modules\Theme\Requests\ThemeSettingsRequest;
use Tagler\Modules\Theme\Resources\ThemeDetailResource;
use Tagler\Modules\Theme\Resources\ThemeHistoryResource;
use Tagler\Modules\Theme\Resources\ThemeResource;
use Tagler\Modules\Theme\Resources\ThemeRevisionResource;
use Tagler\Modules\Theme\Resources\ThemeSettingFieldResource;
use Tagler\Modules\Theme\Support\ThemeManifest;

class ThemeController extends Controller
{
    public function __construct(
        private readonly ThemeRegistryContract $registry,
        private readonly ThemeServiceContract $themes,
    ) {}

    public function index(): Response
    {
        $activeSlug = $this->themes->activeTheme()?->slug;

        return Inertia::render('themes/index', [
            'themes' => collect($this->registry->all())
                ->map(fn (ThemeManifest $theme): array => ThemeResource::make($theme, $activeSlug)->resolve())
                ->values()
                ->all(),
            'status' => session('status'),
        ]);
    }

    public function settings(string $slug): Response
    {
        $theme = $this->themes->findOrFail($slug);

        return Inertia::render('themes/settings', [
            'theme' => ThemeDetailResource::make($theme, $this->themes->activeTheme()?->slug)->resolve(),
            'fields' => collect($theme->settings)
                ->map(fn (array $definition, string $key): array => ThemeSettingFieldResource::make($definition, $key)->resolve())
                ->values()
                ->all(),
            'values' => $this->themes->settingsFor($theme),
            'font_labels' => collect(ThemeFontEnum::cases())
                ->mapWithKeys(fn (ThemeFontEnum $font): array => [$font->value => $font->label()])
                ->all(),
            'history' => ThemeHistoryResource::collection($this->themes->history($slug)->values())->resolve(),
            'revisions' => ThemeRevisionResource::collection($this->themes->revisions($slug)->values())->resolve(),
            'status' => session('status'),
        ]);
    }

    public function restoreRevision(string $slug, int $revision): RedirectResponse
    {
        $this->themes->restoreRevision($slug, $revision, auth()->user()?->id);

        return redirect()->route('themes.settings', $slug)->with('status', __('theme.messages.theme_restored'));
    }

    public function updateSettings(ThemeSettingsRequest $request, string $slug): RedirectResponse
    {
        $payload = $request->validated();

        $this->themes->updateSettings($slug, $payload['values'], auth()->user()?->id);

        return redirect()->route('themes.settings', $slug)->with('status', __('theme.messages.settings_saved'));
    }

    public function update(ThemeDetailsRequest $request, string $slug): RedirectResponse
    {
        $payload = $request->validated();

        $this->themes->updateDetails($slug, $payload['name'], $payload['description'] ?? null, auth()->user()?->id);

        return redirect()->route('themes.settings', $slug)->with('status', __('theme.messages.details_saved'));
    }

    public function activate(string $slug): RedirectResponse
    {
        $theme = $this->themes->activate($slug, auth()->user()?->id);

        return redirect()->route('themes.index')->with('status', __('theme.messages.activated', ['name' => $theme->name]));
    }

    public function destroy(string $slug): RedirectResponse
    {
        $name = $this->themes->findOrFail($slug)->name;
        $this->themes->delete($slug, auth()->user()?->id);

        return redirect()->route('themes.index')->with('status', __('theme.messages.deleted', ['name' => $name]));
    }

    public function import(ThemeImportRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        $theme = $this->themes->import($payload['file']->getRealPath(), $request->boolean('replace'), auth()->user()?->id);

        return redirect()->route('themes.index')->with('status', __('theme.messages.imported', ['name' => $theme->name]));
    }

    public function export(string $slug): BinaryFileResponse
    {
        return response()->download($this->themes->export($slug), "theme-{$slug}.zip")->deleteFileAfterSend();
    }

    public function duplicate(ThemeDuplicateRequest $request, string $slug): RedirectResponse
    {
        $payload = $request->validated();

        $theme = $this->themes->duplicate($slug, $payload['slug'], $payload['name'], auth()->user()?->id);

        return redirect()->route('themes.index')->with('status', __('theme.messages.duplicated', ['name' => $theme->name]));
    }
}
