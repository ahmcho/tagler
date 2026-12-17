<?php

namespace Tests\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Tagler\Modules\Pages\Database\Factories\PageFactory;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * Builds a page with one translation for tests. Pass `path` in the translation for a nested page.
 */
final class PageFixtures
{
    /**
     * @param  array<string, mixed>  $attributes  Page columns, for example `parent_id` or `is_homepage`.
     * @param  array<string, mixed>  $translation  Translation fields, for example `slug`, `path` or `locale`.
     */
    public static function create(array $attributes = [], array $translation = []): Page
    {
        $page = Page::factory()
            ->withTranslation($translation['locale'] ?? null, Arr::except($translation, 'locale'))
            ->create($attributes);

        return $page->load('translations');
    }

    /**
     * Adds one more locale to a saved page. Fields not given get the factory values.
     *
     * @param  array<string, mixed>  $values  Translation fields, for example `slug` or `path`.
     */
    public static function addTranslation(Page $page, string $locale, array $values = []): void
    {
        $page->syncTranslations([$locale => PageFactory::translationValues($values)]);
    }

    /**
     * The stored fields of one page in one locale, read from the database: field => value.
     *
     * @return array<string, string>
     */
    public static function values(int $pageId, ?string $locale = null): array
    {
        return self::rows()
            ->where('translatable_id', $pageId)
            ->where('locale', $locale ?? config('app.locale'))
            ->pluck('value', 'field')
            ->all();
    }

    /**
     * The model_translations rows of all pages.
     *
     * @return Builder<ModelTranslation>
     */
    public static function rows(): Builder
    {
        return ModelTranslation::query()->where('translatable_type', 'page');
    }

    /**
     * A valid store or update payload. Each locale starts blank, and the default locale gets a title and slug.
     *
     * @param  array<string, mixed>  $fields  Page columns
     * @param  array<string, array<string, mixed>>  $translations  Locale => translation fields
     * @return array<string, mixed>
     */
    public static function payload(array $fields = [], array $translations = []): array
    {
        $default = config('app.locale');
        $locales = array_column(config('app.supported_locales'), 'code');

        $blank = array_fill_keys($locales, ['title' => null, 'subtitle' => null, 'slug' => null, 'body' => null]);
        $blank[$default] = ['title' => 'About', 'slug' => 'about'];

        foreach ($translations as $locale => $fieldsForLocale) {
            $blank[$locale] = array_merge($blank[$locale] ?? [], $fieldsForLocale);
        }

        return array_merge(['status' => 'published', 'parent_id' => null, 'translations' => $blank], $fields);
    }
}
