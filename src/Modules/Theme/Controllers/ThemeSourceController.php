<?php

namespace Tagler\Modules\Theme\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Crud\Exceptions\ModelHasRelationsException;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;
use Tagler\Modules\Theme\Requests\ThemeSourceNameRequest;
use Tagler\Modules\Theme\Requests\ThemeSourceRequest;
use Tagler\Modules\Theme\Support\PublicThemeView;
use Tagler\Modules\Theme\Support\ThemePackageReader;

/**
 * The editor for layouts, partials, templates, content blocks and assets. The `themes.sources` gate on the routes checks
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
                ->filter(fn (ThemeSourceTypeEnum $case): bool => (bool) $request->user()?->can($case->permission()))
                ->map(fn (ThemeSourceTypeEnum $case): array => ['value' => $case->value, 'icon' => $case->icon()])
                ->values()
                ->all(),
            'names' => $names,
            'source_name' => $name,
            'can_create' => $sourceType !== ThemeSourceTypeEnum::Template,
            'locales' => $sourceType === ThemeSourceTypeEnum::Content ? $this->localeOptions() : [],
            'files' => $name === null ? [] : $this->files($slug, $sourceType, $name),
            'preview_pages' => $this->sources->previewPages(in_array(app()->getLocale(), LocaleEnum::codes(), true) ? app()->getLocale() : (string) config('app.fallback_locale')),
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
     * Deletes one source. For a content block, `?locale=` names the locale to delete; without it, every locale of
     * the block is deleted.
     */
    public function destroy(Request $request, string $slug, string $type, string $name): RedirectResponse
    {
        $sourceType = ThemeSourceTypeEnum::from($type);
        abort_if($sourceType === ThemeSourceTypeEnum::Template, 404);

        $locale = $request->query('locale');
        $wholeBlock = $sourceType === ThemeSourceTypeEnum::Content && ($locale === null || $locale === '');
        $source = $wholeBlock ? null : $this->sources->find($slug, $sourceType, $name, $locale);
        abort_if(! $wholeBlock && $source === null, 404);

        try {
            $wholeBlock
                ? $this->sources->deleteContent($this->themes->modelOrFail($slug), $name, $request->user()?->id)
                : $this->sources->delete($source, $request->user()?->id);
        } catch (ModelHasRelationsException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        return redirect()->route('themes.sources.index', ['slug' => $slug, 'type' => $type])
            ->with('status', __('theme.messages.source_deleted', ['source' => $source?->label() ?? 'content/'.$name]));
    }

    /**
     * Renames a source and the calls to it. A layout rename of the active theme also moves the pages that pick it.
     */
    public function rename(ThemeSourceNameRequest $request, string $slug, string $type, string $name): RedirectResponse
    {
        $sourceType = ThemeSourceTypeEnum::from($type);
        abort_if($sourceType === ThemeSourceTypeEnum::Template, 404);

        $payload = $request->validated();
        $newName = (string) $payload['new_name'];

        try {
            $changed = $this->sources->rename($this->themes->modelOrFail($slug), $sourceType, $name, $newName, $request->user()?->id);
        } catch (ModelHasRelationsException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        $replace = ['source' => $type.'/'.$name, 'name' => $newName, 'sources' => implode(', ', $changed['sources'])];
        $message = __($changed['sources'] === [] ? 'theme.messages.source_renamed' : 'theme.messages.source_renamed_with_calls', $replace);

        if ($changed['pages'] !== []) {
            $message .= ' '.__('theme.messages.pages_moved', ['pages' => implode(', ', $changed['pages'])]);
        }

        return redirect()->route('themes.sources.index', ['slug' => $slug, 'type' => $type, 'name' => $newName])
            ->with('status', $message);
    }

    public function duplicate(ThemeSourceNameRequest $request, string $slug, string $type, string $name): RedirectResponse
    {
        $sourceType = ThemeSourceTypeEnum::from($type);
        abort_if($sourceType === ThemeSourceTypeEnum::Template, 404);

        $payload = $request->validated();
        $newName = (string) $payload['new_name'];
        $this->sources->duplicate($this->themes->modelOrFail($slug), $sourceType, $name, $newName, $request->user()?->id);

        return redirect()->route('themes.sources.index', ['slug' => $slug, 'type' => $type, 'name' => $newName])
            ->with('status', __('theme.messages.source_duplicated', ['source' => $type.'/'.$name, 'name' => $newName]));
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

        if ($type === ThemeSourceTypeEnum::Asset) {
            return preg_match('#^'.ThemePackageReader::ASSET_NAME_PATTERN.'$#', $name) === 1;
        }

        return preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $name) === 1;
    }

    /**
     * One editor file for each locale of a content block, or one file for the other types.
     *
     * @return list<array{locale: string|null, body: string, exists: bool, warnings: list<string>, revisions: array<int, array{id: int, user: string|null, created_at: string}>}>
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
        /** @var list<array{code: string, name: string}> $locales */
        $locales = config('app.supported_locales', []);

        return array_map(
            fn (array $locale): array => [
                'code' => $locale['code'],
                'name' => $locale['name'],
                'country' => config("modules.pages.locale_countries.{$locale['code']}"),
            ],
            $locales,
        );
    }
}
