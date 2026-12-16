<?php

namespace App\Modules\Theme\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Contracts\ThemeSourceServiceContract;
use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use App\Modules\Theme\Models\ThemeSourceRevision;
use App\Modules\Theme\Requests\ThemeSourceRequest;
use App\Modules\Theme\Support\PublicThemeView;
use Crud\Exceptions\ModelHasRelationsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The editor for layouts, partials, templates and content blocks. The `themes.sources` gate on the routes checks
 * the permission of the route's type.
 */
class ThemeSourceController extends Controller
{
    public function __construct(
        private readonly ThemeServiceContract $themes,
        private readonly ThemeSourceServiceContract $sources,
    ) {}

    /**
     * `?name=` picks the source. A valid name that does not exist yet opens an empty editor, and its first save
     * creates it.
     */
    public function index(Request $request, string $slug, string $type): Response
    {
        $theme = $this->themes->findOrFail($slug);
        $sourceType = ThemeSourceTypeEnum::from($type);
        $names = $sourceType === ThemeSourceTypeEnum::Template ? PublicThemeView::TEMPLATES : $theme->names($sourceType);
        sort($names);

        $requested = (string) $request->query('name', '');
        $name = $this->isAllowedName($sourceType, $requested) ? $requested : ($names[0] ?? null);

        return Inertia::render('themes/sources', [
            'theme' => ['slug' => $theme->slug, 'name' => $theme->name],
            'type' => $sourceType->value,
            'types' => collect(ThemeSourceTypeEnum::cases())
                ->filter(fn (ThemeSourceTypeEnum $case): bool => $case !== ThemeSourceTypeEnum::Asset && (bool) $request->user()?->can($case->permission()))
                ->map(fn (ThemeSourceTypeEnum $case): string => $case->value)
                ->values()
                ->all(),
            'names' => $names,
            'source_name' => $name,
            'can_create' => $sourceType !== ThemeSourceTypeEnum::Template,
            'locales' => $sourceType === ThemeSourceTypeEnum::Content ? $this->localeOptions() : [],
            'files' => $name === null ? [] : $this->files($slug, $sourceType, $name),
            'status' => session('status'),
        ]);
    }

    public function update(ThemeSourceRequest $request, string $slug, string $type, string $name): RedirectResponse
    {
        $sourceType = ThemeSourceTypeEnum::from($type);
        abort_unless($this->isAllowedName($sourceType, $name), 404);

        $theme = $this->themes->modelOrFail($slug);
        $payload = $request->validated();
        $bodies = $sourceType === ThemeSourceTypeEnum::Content ? $payload['bodies'] : ['' => $payload['body'] ?? ''];

        foreach ($bodies as $locale => $body) {
            $locale = $locale === '' ? null : (string) $locale;

            // An empty locale of a content block that was never stored stays unstored.
            if ($locale !== null && ($body ?? '') === '' && $this->sources->find($slug, $sourceType, $name, $locale) === null) {
                continue;
            }

            $this->sources->save($theme, $sourceType, $name, $locale, (string) $body, $request->user()?->id);
        }

        return redirect()->route('themes.sources.index', ['slug' => $slug, 'type' => $type, 'name' => $name])
            ->with('status', __('theme.messages.source_saved', ['source' => $sourceType->value.'/'.$name]));
    }

    /**
     * Deletes one source. For a content block, `?locale=` names the locale to delete.
     */
    public function destroy(Request $request, string $slug, string $type, string $name): RedirectResponse
    {
        $sourceType = ThemeSourceTypeEnum::from($type);
        abort_if($sourceType === ThemeSourceTypeEnum::Template, 404);

        $source = $this->sources->find($slug, $sourceType, $name, $request->query('locale'));
        abort_if($source === null, 404);

        try {
            $this->sources->delete($source, $request->user()?->id);
        } catch (ModelHasRelationsException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        return redirect()->route('themes.sources.index', ['slug' => $slug, 'type' => $type])
            ->with('status', __('theme.messages.source_deleted', ['source' => $source->label()]));
    }

    /**
     * Puts a revision back. For a content block, `?locale=` names the locale.
     */
    public function restore(Request $request, string $slug, string $type, string $name, int $revision): RedirectResponse
    {
        $source = $this->sources->find($slug, ThemeSourceTypeEnum::from($type), $name, $request->query('locale'));
        abort_if($source === null, 404);

        $this->sources->restore($source, $revision, $request->user()?->id);

        return redirect()->route('themes.sources.index', ['slug' => $slug, 'type' => $type, 'name' => $name])
            ->with('status', __('theme.messages.source_restored', ['source' => $source->label()]));
    }

    private function isAllowedName(ThemeSourceTypeEnum $type, string $name): bool
    {
        if ($type === ThemeSourceTypeEnum::Template) {
            return in_array($name, PublicThemeView::TEMPLATES, true);
        }

        return preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $name) === 1;
    }

    /**
     * One editor file for each locale of a content block, or one file for the other types.
     *
     * @return list<array{locale: string|null, body: string, exists: bool, warnings: list<string>, revisions: list<array{id: int, user: string|null, created_at: string}>}>
     */
    private function files(string $slug, ThemeSourceTypeEnum $type, string $name): array
    {
        $locales = $type === ThemeSourceTypeEnum::Content ? array_column(config('app.supported_locales', []), 'code') : [null];

        return array_map(function (?string $locale) use ($slug, $type, $name): array {
            $source = $this->sources->find($slug, $type, $name, $locale);

            return [
                'locale' => $locale,
                'body' => $source->body ?? '',
                'exists' => $source !== null,
                'warnings' => $source === null ? [] : $this->sources->warnings($type, $source->body),
                'revisions' => $source === null ? [] : $this->sources->revisions($source)
                    ->map(fn (ThemeSourceRevision $revision): array => [
                        'id' => $revision->id,
                        'user' => $revision->user?->name,
                        'created_at' => $revision->created_at->format('Y-m-d H:i'),
                    ])
                    ->values()
                    ->all(),
            ];
        }, $locales);
    }

    /**
     * @return list<array{code: string, name: string, country: string|null}>
     */
    private function localeOptions(): array
    {
        return array_map(
            fn (array $locale): array => [
                'code' => $locale['code'],
                'name' => $locale['name'],
                'country' => config("modules.pages.locale_countries.{$locale['code']}"),
            ],
            config('app.supported_locales', []),
        );
    }
}
