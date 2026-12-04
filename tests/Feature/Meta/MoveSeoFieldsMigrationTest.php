<?php

use Illuminate\Support\Facades\DB;
use Tests\Support\PageFixtures;

/**
 * Runs the data migration of the page SEO fields, starting from the old shape that `down()` restores.
 */
beforeEach(function (): void {
    $this->migration = require base_path('app/Modules/Pages/Database/Migrations/2026_12_04_200100_move_seo_fields_to_seo_meta.php');
    $this->migration->down();
});

afterEach(function (): void {
    if (DB::getSchemaBuilder()->hasColumn('page_translations', 'seo_title')) {
        $this->migration->up();
    }
});

test('up copies the page SEO fields into seo_meta and drops the columns', function (): void {
    $withSeo = PageFixtures::create([], ['locale' => 'en', 'slug' => 'a', 'path' => 'a']);
    PageFixtures::create([], ['locale' => 'en', 'slug' => 'b', 'path' => 'b']);
    DB::table('page_translations')->where('page_id', $withSeo->id)->update(['seo_title' => 'Title', 'seo_description' => str_repeat('d', 500)]);

    $this->migration->up();

    expect(DB::table('seo_meta')->get(['metable_type', 'metable_id', 'locale', 'seo_title', 'seo_description'])->map(fn ($row) => (array) $row)->all())
        ->toBe([['metable_type' => 'page', 'metable_id' => $withSeo->id, 'locale' => 'en', 'seo_title' => 'Title', 'seo_description' => str_repeat('d', 500)]])
        ->and(DB::getSchemaBuilder()->hasColumns('page_translations', ['seo_title', 'seo_description']))->toBeFalse();
});

test('down restores the columns and copies the values back', function (): void {
    $page = PageFixtures::create([], ['locale' => 'en', 'slug' => 'a', 'path' => 'a']);
    DB::table('page_translations')->where('page_id', $page->id)->update(['seo_title' => 'Title', 'seo_description' => 'Text']);
    $this->migration->up();

    $this->migration->down();

    expect(DB::table('page_translations')->where('page_id', $page->id)->first(['seo_title', 'seo_description']))
        ->seo_title->toBe('Title')
        ->seo_description->toBe('Text')
        ->and(DB::table('seo_meta')->count())->toBe(0);
});
