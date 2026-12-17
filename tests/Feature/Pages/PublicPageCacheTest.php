<?php

use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tests\Support\PageFixtures;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $this->locale = config('app.locale');
    ThemeFixtures::activateDefault();
});

/**
 * @param  list<string>  $permissions
 */
function cacheUser(array $permissions): User
{
    $role = Role::create(['name' => 'Cache '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('clearing the page cache needs the pages.clear-cache permission', function (): void {
    $this->actingAs(cacheUser(['pages.index']))
        ->post(route('pages.clear-cache'))
        ->assertForbidden();
});

test('a cached page keeps its props until the clear cache button is pressed', function (): void {
    PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'about', 'path' => 'about', 'body' => '<p>Old</p>']);

    $this->get("/{$this->locale}/about")
        ->assertSee('<p>Old</p>', false);

    PageFixtures::rows()->where('field', 'body')->where('value', '<p>Old</p>')->update(['value' => '<p>New</p>']);

    $this->get("/{$this->locale}/about")
        ->assertSee('<p>Old</p>', false);

    $this->actingAs(cacheUser(['pages.clear-cache']))
        ->post(route('pages.clear-cache'))
        ->assertSessionHas('status', __('pages.messages.cache_cleared'));

    $this->get("/{$this->locale}/about")
        ->assertSee('<p>New</p>', false);
});

test('saving a translation clears its cached props without the button', function (): void {
    $page = PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'news', 'path' => 'news', 'body' => '<p>Old</p>']);

    $this->get("/{$this->locale}/news")
        ->assertSee('<p>Old</p>', false);

    $page->syncTranslations([$this->locale => ['body' => '<p>Saved</p>']]);

    $this->get("/{$this->locale}/news")
        ->assertSee('<p>Saved</p>', false);
});

test('the preview always shows the saved body, not the cached one', function (): void {
    $page = PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'draft-page', 'path' => 'draft-page', 'body' => '<p>Old</p>']);

    $this->get("/{$this->locale}/draft-page");

    PageFixtures::rows()->where('field', 'body')->where('value', '<p>Old</p>')->update(['value' => '<p>New</p>']);

    $previewUrl = URL::temporarySignedRoute('pages.preview.show', now()->addMinutes(30), ['page' => $page, 'locale' => $this->locale]);

    $this->get($previewUrl)
        ->assertSee('<p>New</p>', false);
});
