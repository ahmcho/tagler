<?php

use App\Models\User;
use App\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Auth\Models\Role;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    ThemeFixtures::installDefault();
});

/**
 * @param  list<string>  $permissions
 */
function previewUser(array $permissions): User
{
    $role = Role::create(['name' => 'Preview '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('the theme preview needs the themes.index permission', function (): void {
    $this->actingAs(previewUser(['pages.index']))
        ->get(route('themes.preview', ['default', 'home']))
        ->assertForbidden();
});

test('the preview renders the template of an inactive theme with sample content', function (): void {
    $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', ['default', 'home']))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->where('page.path', 'preview')
            ->has('children', 2)
            ->where('theme.tokens.--theme-primary-color', '#2563eb'));
});

test('the preview renders the theme component for the template', function (): void {
    $response = $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', ['default', 'home']))
        ->assertOk();

    expect($response->viewData('page')['component'])->toBe('theme/default/home');
});

test('the preview answers 404 for a template the theme does not provide', function (): void {
    $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', ['default', 'shop.index']))
        ->assertNotFound();
});

test('the preview answers 404 for an unknown theme', function (): void {
    $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', ['no-such-theme', 'home']))
        ->assertNotFound();
});

test('the blog template previews get sample posts in the shape their templates read', function (): void {
    $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', ['default', 'blog.index']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('posts', 2)->has('pagination.label')->has('labels.read_more'));

    $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', ['default', 'blog.post']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('post.series.parts', 2)->has('post.author.name')->has('body'));
});
