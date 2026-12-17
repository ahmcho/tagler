<?php

use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tests\Support\PageFixtures;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    $this->locale = config('app.locale');
    ThemeFixtures::activateProbe();
});

test('the public page passes the sanitised body to the view', function (): void {
    PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'about', 'path' => 'about', 'body' => '<p>Hello</p>']);

    $context = ThemeFixtures::context($this->get("/{$this->locale}/about"));

    expect($context['body'])->toBe('<p>Hello</p>')
        ->and($context['children'])->toBe([]);
});

test('the children list holds only live children in the current locale, sorted by title', function (): void {
    $parent = PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'services', 'path' => 'services', 'title' => 'Services']);
    PageFixtures::create(['parent_id' => $parent->id], ['locale' => $this->locale, 'slug' => 'web', 'path' => 'services/web', 'title' => 'Web']);
    PageFixtures::create(['parent_id' => $parent->id], ['locale' => $this->locale, 'slug' => 'design', 'path' => 'services/design', 'title' => 'Design']);
    PageFixtures::create(
        ['parent_id' => $parent->id, 'status' => PageStatusEnum::Draft],
        ['locale' => $this->locale, 'slug' => 'hidden', 'path' => 'services/hidden', 'title' => 'Hidden'],
    );

    $children = ThemeFixtures::context($this->get("/{$this->locale}/services"))['children'];

    expect($children)->toHaveCount(2)
        ->and($children[0]['title'])->toBe('Design')
        ->and($children[0]['url'])->toBe("/{$this->locale}/services/design")
        ->and($children[1]['title'])->toBe('Web');
});

test('the not-found page has no body and no children', function (): void {
    $context = ThemeFixtures::context($this->get('/missing-page')->assertNotFound());

    expect($context['body'])->toBeNull()
        ->and($context['children'])->toBe([]);
});

test('a markdown body is rendered to html for the visitor', function (): void {
    PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'notes', 'path' => 'notes', 'body' => "## Notes\n\n- [x] first\n", 'body_format' => 'markdown']);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/notes"))['body'])
        ->toContain('<h2 id="notes">Notes</h2>')
        ->toContain('type="checkbox"');
});
