<?php

use App\Models\User;
use App\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Auth\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PageFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $this->locale = config('app.locale');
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
        ->assertInertia(fn (Assert $page) => $page->where('body', '<p>Old</p>'));

    DB::table('page_translations')->where('path', 'about')->update(['body' => '<p>New</p>']);

    $this->get("/{$this->locale}/about")
        ->assertInertia(fn (Assert $page) => $page->where('body', '<p>Old</p>'));

    $this->actingAs(cacheUser(['pages.clear-cache']))
        ->post(route('pages.clear-cache'))
        ->assertSessionHas('status', __('pages.messages.cache_cleared'));

    $this->get("/{$this->locale}/about")
        ->assertInertia(fn (Assert $page) => $page->where('body', '<p>New</p>'));
});

test('saving a translation clears its cached props without the button', function (): void {
    $page = PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'news', 'path' => 'news', 'body' => '<p>Old</p>']);

    $this->get("/{$this->locale}/news")
        ->assertInertia(fn (Assert $page) => $page->where('body', '<p>Old</p>'));

    $page->translationFor($this->locale)->update(['body' => '<p>Saved</p>']);

    $this->get("/{$this->locale}/news")
        ->assertInertia(fn (Assert $page) => $page->where('body', '<p>Saved</p>'));
});

test('the preview always shows the saved body, not the cached one', function (): void {
    $page = PageFixtures::create([], ['locale' => $this->locale, 'slug' => 'draft-page', 'path' => 'draft-page', 'body' => '<p>Old</p>']);

    $this->get("/{$this->locale}/draft-page");

    DB::table('page_translations')->where('path', 'draft-page')->update(['body' => '<p>New</p>']);

    $previewUrl = URL::temporarySignedRoute('pages.preview.show', now()->addMinutes(30), ['page' => $page, 'locale' => $this->locale]);

    $this->get($previewUrl)
        ->assertInertia(fn (Assert $inertia) => $inertia->where('body', '<p>New</p>'));
});
