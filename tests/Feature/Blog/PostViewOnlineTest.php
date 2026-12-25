<?php

use App\Models\User;
use Illuminate\Support\Str;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Pages\Enums\LocaleEnum;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
});

function postViewOnlineUser(string $permission): User
{
    $role = Role::create(['name' => 'Post view online '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permission);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('a live post redirects to its public address', function (): void {
    $locale = LocaleEnum::default();
    $post = Post::factory()->withTranslation($locale, ['slug' => 'live-post'])->create();

    $this->actingAs(postViewOnlineUser('blog.update'))
        ->get(route('posts.view-online', $post))
        ->assertRedirect("/{$locale}/".config('modules.blog.path').'/live-post');
});

test('a post that is not live redirects to a signed preview', function (string $state): void {
    $post = Post::factory()->{$state}()->withTranslation(LocaleEnum::default())->create();

    $response = $this->actingAs(postViewOnlineUser('blog.update'))
        ->get(route('posts.view-online', $post))
        ->assertRedirect();

    expect((string) $response->headers->get('Location'))->toContain('preview/posts/')->toContain('signature=');
})->with(['draft', 'scheduled']);

test('a user without update permission cannot use view online', function (): void {
    $post = Post::factory()->withTranslation(LocaleEnum::default())->create();

    $this->actingAs(postViewOnlineUser('blog.index'))
        ->get(route('posts.view-online', $post))
        ->assertForbidden();
});

test('a post without a default-locale translation is not found', function (): void {
    $post = Post::factory()->withTranslation('ru')->create();

    $this->actingAs(postViewOnlineUser('blog.update'))
        ->get(route('posts.view-online', $post))
        ->assertNotFound();
});
