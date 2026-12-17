<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tagler\Modules\Pages\Models\Page;
use Tests\Support\PageFixtures;

/**
 * Runs the move of page translations into model_translations, starting from the page_translations table that
 * `down()` restores.
 */
beforeEach(function (): void {
    $this->migration = require base_path('src/Modules/Pages/Database/Migrations/2026_12_10_174711_move_page_translations_to_model_translations.php');
    $this->migration->down();
});

afterEach(function (): void {
    if (DB::getSchemaBuilder()->hasTable('page_translations')) {
        $this->migration->up();
    }
});

test('up copies each non-blank field into model_translations and drops page_translations', function (): void {
    $page = Page::factory()->create();
    DB::table('page_translations')->insert([
        ['page_id' => $page->id, 'locale' => 'en', 'title' => 'About', 'subtitle' => null, 'slug' => 'about', 'path' => 'about', 'body' => '<p>Hi</p>', 'body_format' => 'html'],
        ['page_id' => $page->id, 'locale' => 'az', 'title' => 'Haqqında', 'subtitle' => '', 'slug' => 'haqqinda', 'path' => 'haqqinda', 'body' => null, 'body_format' => 'markdown'],
    ]);

    $this->migration->up();

    expect(PageFixtures::values($page->id, 'en'))->toEqualCanonicalizing(['title' => 'About', 'slug' => 'about', 'path' => 'about', 'body' => '<p>Hi</p>', 'body_format' => 'html'])
        ->and(PageFixtures::values($page->id, 'az'))->toEqualCanonicalizing(['title' => 'Haqqında', 'slug' => 'haqqinda', 'path' => 'haqqinda', 'body_format' => 'markdown'])
        ->and(DB::getSchemaBuilder()->hasTable('page_translations'))->toBeFalse();
});

test('down copies the rows back and removes the page rows from model_translations', function (): void {
    $page = Page::factory()->create();
    DB::table('page_translations')->insert(['page_id' => $page->id, 'locale' => 'en', 'title' => 'About', 'subtitle' => 'Sub', 'slug' => 'about', 'path' => 'about', 'body' => null, 'body_format' => 'markdown']);
    $this->migration->up();

    $this->migration->down();

    expect((array) DB::table('page_translations')->first(['page_id', 'locale', 'title', 'subtitle', 'slug', 'path', 'body', 'body_format']))
        ->toBe(['page_id' => $page->id, 'locale' => 'en', 'title' => 'About', 'subtitle' => 'Sub', 'slug' => 'about', 'path' => 'about', 'body' => null, 'body_format' => 'markdown'])
        ->and(PageFixtures::rows()->count())->toBe(0);
});

test('the path index rejects a second page with the same path in the same locale', function (): void {
    $this->migration->up();
    PageFixtures::create([], ['locale' => 'en', 'slug' => 'about', 'path' => 'about']);

    expect(fn () => DB::transaction(fn () => PageFixtures::create([], ['locale' => 'en', 'slug' => 'other', 'path' => 'about'])))
        ->toThrow(QueryException::class);
});
