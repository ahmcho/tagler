<?php

use Illuminate\Support\Facades\DB;
use Tagler\Modules\Pages\Models\Page;

/**
 * Runs the data migration of the page SEO fields, starting from the old shape that `down()` restores. The later move
 * to model_translations is rolled back first, because this migration works on page_translations.
 */
beforeEach(function (): void {
    $this->laterMigration = require base_path('src/Modules/Pages/Database/Migrations/2026_12_10_174711_move_page_translations_to_model_translations.php');
    $this->laterMigration->down();

    $this->migration = require base_path('src/Modules/Pages/Database/Migrations/2026_12_04_200100_move_seo_fields_to_seo_meta.php');
    $this->migration->down();
});

afterEach(function (): void {
    if (DB::getSchemaBuilder()->hasColumn('page_translations', 'seo_title')) {
        $this->migration->up();
    }

    $this->laterMigration->up();
});

/**
 * A page with one row in the old page_translations table.
 */
function pageWithOldTranslation(string $slug): Page
{
    $page = Page::factory()->create();

    DB::table('page_translations')->insert(['page_id' => $page->id, 'locale' => 'en', 'title' => 'T', 'slug' => $slug, 'path' => $slug]);

    return $page;
}

test('up copies the page SEO fields into seo_meta and drops the columns', function (): void {
    $withSeo = pageWithOldTranslation('a');
    pageWithOldTranslation('b');
    DB::table('page_translations')->where('page_id', $withSeo->id)->update(['seo_title' => 'Title', 'seo_description' => str_repeat('d', 500)]);

    $this->migration->up();

    expect(DB::table('seo_meta')->get(['metable_type', 'metable_id', 'locale', 'seo_title', 'seo_description'])->map(fn ($row) => (array) $row)->all())
        ->toBe([['metable_type' => 'page', 'metable_id' => $withSeo->id, 'locale' => 'en', 'seo_title' => 'Title', 'seo_description' => str_repeat('d', 500)]])
        ->and(DB::getSchemaBuilder()->hasColumns('page_translations', ['seo_title', 'seo_description']))->toBeFalse();
});

test('down restores the columns and copies the values back', function (): void {
    $page = pageWithOldTranslation('a');
    DB::table('page_translations')->where('page_id', $page->id)->update(['seo_title' => 'Title', 'seo_description' => 'Text']);
    $this->migration->up();

    $this->migration->down();

    expect(DB::table('page_translations')->where('page_id', $page->id)->first(['seo_title', 'seo_description']))
        ->seo_title->toBe('Title')
        ->seo_description->toBe('Text')
        ->and(DB::table('seo_meta')->count())->toBe(0);
});
