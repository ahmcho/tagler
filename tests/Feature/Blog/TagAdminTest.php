<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Tag;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->locale = config('app.locale');
    $this->other = collect(config('app.supported_locales'))->pluck('code')->first(fn (string $code): bool => $code !== $this->locale);
});

function tagEditor(array $permissions): User
{
    $role = Role::create(['name' => 'Tags '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    return User::factory()->create()->assignRole($role);
}

test('tag screens need the tag permissions', function (): void {
    $tag = Tag::factory()->withName($this->locale, 'News')->create();

    $this->actingAs(tagEditor(['blog.index']))->get(route('tags.index'))->assertForbidden();
    $this->actingAs(tagEditor(['tags.index']))->get(route('tags.edit', $tag))->assertForbidden();
    $this->actingAs(tagEditor(['tags.index']))->delete(route('tags.destroy', $tag))->assertForbidden();
});

test('the list shows each tag with its slug and post count', function (): void {
    $tag = Tag::factory()->withName($this->locale, 'News', 'news')->create();
    $tag->posts()->attach(Post::factory()->count(2)->create());

    $this->actingAs(tagEditor(['tags.index']))
        ->get(route('tags.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tags/index')
            ->where('tags.data.0.name', 'News')
            ->where('tags.data.0.slug', 'news')
            ->where('tags.data.0.posts_count', 2));
});

test('the list sends the message of the last action', function (): void {
    $this->actingAs(tagEditor(['tags.index']))
        ->withSession(['status' => 'Saved.'])
        ->get(route('tags.index'))
        ->assertInertia(fn (Assert $page) => $page->where('status', 'Saved.'));
});

test('a tag needs a name and a slug in the default locale and keeps the others optional', function (): void {
    $this->actingAs(tagEditor(['tags.store']))
        ->post(route('tags.store'), ['translations' => [$this->locale => ['name' => '', 'slug' => '']]])
        ->assertSessionHasErrors(["translations.{$this->locale}.name", "translations.{$this->locale}.slug"]);

    $this->actingAs(tagEditor(['tags.store']))
        ->post(route('tags.store'), ['translations' => [
            $this->locale => ['name' => 'News', 'slug' => 'news'],
            $this->other => ['name' => '', 'slug' => ''],
        ]])
        ->assertRedirect(route('tags.index'));

    $tag = Tag::query()->sole();
    expect($tag->availableLocales())->toBe([$this->locale])
        ->and($tag->translationFor($this->locale)->slug)->toBe('news');
});

test('a tag locale is refused when it has only a name or a bad slug', function (array $translation, string $error): void {
    $this->actingAs(tagEditor(['tags.store']))
        ->post(route('tags.store'), ['translations' => [
            $this->locale => ['name' => 'News', 'slug' => 'news'],
            $this->other => $translation,
        ]])
        ->assertSessionHasErrors(["translations.{$this->other}.slug" => __($error, ['locale' => $this->other])]);

    expect(Tag::query()->count())->toBe(0);
})->with([
    'name without slug' => [['name' => 'Xəbər', 'slug' => ''], 'blog.errors.term_needs_name_and_slug'],
    'slug with spaces' => [['name' => 'Xəbər', 'slug' => 'two words'], 'blog.errors.invalid_slug'],
]);

test('a slug must be free in its locale but may repeat in another locale and on the same tag', function (): void {
    $taken = Tag::factory()->withName($this->locale, 'News', 'news')->create();

    $this->actingAs(tagEditor(['tags.store']))
        ->post(route('tags.store'), ['translations' => [$this->locale => ['name' => 'More news', 'slug' => 'news']]])
        ->assertSessionHasErrors(["translations.{$this->locale}.slug" => __('blog.errors.tag_slug_taken', ['slug' => 'news'])]);

    $this->actingAs(tagEditor(['tags.store']))
        ->post(route('tags.store'), ['translations' => [
            $this->locale => ['name' => 'Other', 'slug' => 'other'],
            $this->other => ['name' => 'News', 'slug' => 'news'],
        ]])
        ->assertSessionHasNoErrors();

    $this->actingAs(tagEditor(['tags.update']))
        ->put(route('tags.update', $taken), ['translations' => [$this->locale => ['name' => 'Newer', 'slug' => 'news']]])
        ->assertSessionHasNoErrors();

    expect($taken->fresh('translations')->translationFor($this->locale)->name)->toBe('Newer');
});

test('a rename clears the public post cache', function (): void {
    $tag = Tag::factory()->withName($this->locale, 'News', 'news')->create();
    $version = Cache::get('blog.public.version');

    $this->actingAs(tagEditor(['tags.update']))
        ->put(route('tags.update', $tag), ['translations' => [$this->locale => ['name' => 'Updates', 'slug' => 'news']]])
        ->assertRedirect(route('tags.index'));

    expect(Cache::get('blog.public.version'))->not->toBe($version);
});

test('deleting a tag keeps its posts and removes its translations', function (): void {
    $tag = Tag::factory()->withName($this->locale, 'News', 'news')->create();
    $post = Post::factory()->create();
    $tag->posts()->attach($post);
    $version = Cache::get('blog.public.version');

    $this->actingAs(tagEditor(['tags.destroy']))
        ->delete(route('tags.destroy', $tag))
        ->assertRedirect(route('tags.index'));

    expect(Tag::query()->count())->toBe(0)
        ->and($post->fresh()->tags)->toBeEmpty()
        ->and(DB::table('model_translations')->where('translatable_type', 'tag')->count())->toBe(0)
        ->and(Cache::get('blog.public.version'))->not->toBe($version);
});
