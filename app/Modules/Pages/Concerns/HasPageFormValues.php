<?php

namespace App\Modules\Pages\Concerns;

use App\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use App\Modules\Meta\Resources\SeoMetaFormResource;
use App\Modules\Meta\Rules\SocialImageRule;
use App\Modules\Meta\Services\SeoMetaResolver;
use App\Modules\Pages\Enums\BodyFormatEnum;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Pages\Enums\PageStatusEnum;
use App\Modules\Pages\Models\Page;
use Illuminate\Support\Arr;

/**
 * Builds the form values for the page form.
 */
trait HasPageFormValues
{
    /**
     * The form values of a saved page.
     *
     * @return array{parent_id: int|null, status: PageStatusEnum, publish_date: string|null, publish_time: string|null, layout: string, theme_layout: bool, translations: array<string, array<string, mixed>|null>}
     */
    private function pageValues(?Page $page): array
    {
        return [
            'parent_id' => $page?->parent_id,
            'status' => $page?->status ?? PageStatusEnum::Draft,
            'publish_date' => $page?->publish_date?->format('Y-m-d'),
            'publish_time' => $page?->publish_time,
            'layout' => $page->layout ?? '',
            'theme_layout' => $page === null || $page->theme_layout,
            'translations' => collect(LocaleEnum::codes())
                ->mapWithKeys(fn (string $locale): array => [$locale => $page?->translationFor($locale) === null ? null : Arr::only($page->translationFor($locale)->values, self::TRANSLATION_FIELDS)])
                ->all(),
        ];
    }

    /**
     * The form values stored in a revision, in the same shape as `pageValues()`.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{parent_id: int|null, status: PageStatusEnum, publish_date: string|null, publish_time: string|null, layout: string, theme_layout: bool, translations: array<string, array<string, mixed>|null>}
     */
    private function snapshotValues(array $snapshot): array
    {
        return [
            'parent_id' => $snapshot['parent_id'] ?? null,
            'status' => PageStatusEnum::tryFrom((string) ($snapshot['status'] ?? '')) ?? PageStatusEnum::Draft,
            'publish_date' => $snapshot['publish_date'] ?? null,
            'publish_time' => $snapshot['publish_time'] ?? null,
            'layout' => (string) ($snapshot['layout'] ?? ''),
            'theme_layout' => (bool) ($snapshot['theme_layout'] ?? true),
            'translations' => $snapshot['translations'] ?? [],
        ];
    }

    /**
     * The form model. Every supported locale gets an entry, blank when the page has no translation there. Meta comes
     * from the revision when it holds meta, else it is the saved meta. Older revisions hold no meta.
     *
     * @param  array{parent_id: int|null, status: PageStatusEnum, publish_date: string|null, publish_time: string|null, layout: string, theme_layout: bool, translations: array<string, array<string, mixed>|null>}  $values
     * @return array<string, mixed>
     */
    private function formModel(?Page $page, array $values): array
    {
        $translations = [];

        foreach (LocaleEnum::codes() as $locale) {
            $translations[$locale] = [
                ...$this->formTranslation($values['translations'][$locale] ?? null),
                'meta' => is_array($values['translations'][$locale]['meta'] ?? null)
                    ? $this->revisionMeta($values['translations'][$locale]['meta'])
                    : SeoMetaFormResource::make($page?->seoMetaFor($locale))->resolve(),
            ];
        }

        return [
            'id' => $page?->id,
            'parent_id' => $values['parent_id'],
            'status' => $values['status'],
            'publish_date' => $values['publish_date'],
            'publish_time' => $values['publish_time'],
            'layout' => $values['layout'],
            'theme_layout' => $values['theme_layout'],
            'translations' => $translations,
        ];
    }

    /**
     * One locale's meta from a revision, in the form shape. An image that can no longer be shared becomes null, as
     * `SeoMetaFormResource` does for saved meta, so a save does not fail on a field the user did not touch.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function revisionMeta(array $meta): array
    {
        $values = [...SeoMetaFormResource::make(null)->resolve(), ...$meta];
        $media = app(MediaRepositoryContract::class);

        foreach (['og_image', 'twitter_image'] as $field) {
            if (filled($values[$field]) && ! SocialImageRule::accepts($media->findByUuid((string) $values[$field]))) {
                $values[$field] = null;
            }
        }

        return $values;
    }

    /**
     * One locale's form fields. A field the translation does not hold gets its blank value.
     *
     * @param  array<string, mixed>|null  $translation
     * @return array<string, mixed>
     */
    private function formTranslation(?array $translation): array
    {
        $fields = [];

        foreach ($this->blankTranslationFields() as $field => $blankValue) {
            $fields[$field] = $translation[$field] ?? $blankValue;
        }

        return $fields;
    }

    /**
     * The form field names of a translation, each with the value shown when the page has none.
     *
     * @return array<string, mixed>
     */
    private function blankTranslationFields(): array
    {
        return [
            'title' => '',
            'subtitle' => '',
            'slug' => '',
            'body' => '',
            'body_format' => BodyFormatEnum::Html,
        ];
    }

    /**
     * The automatic meta values of each locale, which the form shows for fields the user has not changed.
     *
     * @return array<string, array<string, mixed>>
     */
    private function metaAutomatic(?Page $page): array
    {
        $resolver = app(SeoMetaResolver::class);

        return collect(LocaleEnum::codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => $resolver->automatic($page, $locale)])
            ->all();
    }

    /**
     * @return array<int, array{code: string, name: string, country: string|null}>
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

    /**
     * Pages that can be chosen as a parent, named by their default-locale title. A page never lists itself.
     *
     * @return array<int, array{id: int, title: string, path: string}>
     */
    private function parentOptions(?Page $page): array
    {
        $defaultLocale = LocaleEnum::default();

        return Page::query()
            ->with('translations')
            ->when($page, fn ($query, Page $current) => $query->whereKeyNot($current->id))
            ->get()
            ->map(fn (Page $candidate): array => [
                'id' => $candidate->id,
                'title' => $candidate->translationFor($defaultLocale)?->title ?? '#'.$candidate->id,
                'path' => $candidate->translationFor($defaultLocale)?->path ?? '',
            ])
            ->values()
            ->all();
    }
}
