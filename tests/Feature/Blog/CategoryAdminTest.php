<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->locale = config('app.locale');
    $this->other = collect(config('app.supported_locales'))->pluck('code')->first(fn (string $code): bool => $code !== $this->locale);
});

function categoryEditor(array $permissions): User
{
    $role = Role::create(['name' => 'Categories '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    return User::factory()->create()->assignRole($role);
}

test('category screens need the category permissions', function (): void {
    $category = Category::factory()->withName($this->locale, 'News')->create();

    $this->actingAs(categoryEditor(['blog.index']))->get(route('categories.index'))->assertForbidden();
    $this->actingAs(categoryEditor(['categories.index']))->get(route('categories.edit', $category))->assertForbidden();
    $this->actingAs(categoryEditor(['categories.index']))->delete(route('categories.destroy', $category))->assertForbidden();
});

test('the list shows each category with its slug and post count', function (): void {
    $category = Category::factory()->withName($this->locale, 'News', 'news')->create();
    $category->posts()->attach(Post::factory()->count(2)->create());

    $this->actingAs(categoryEditor(['categories.index']))
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/index')
            ->where('categories.data.0.name', 'News')
            ->where('categories.data.0.slug', 'news')
            ->where('categories.data.0.posts_count', 2));
});

test('a category needs a name and a slug in the default locale and keeps the others optional', function (): void {
    $this->actingAs(categoryEditor(['categories.store']))
        ->post(route('categories.store'), ['translations' => [$this->locale => ['name' => '', 'slug' => '']]])
        ->assertSessionHasErrors([
            "translations.{$this->locale}.name" => __('validation.required', ['attribute' => __('blog.fields.name', ['locale' => $this->locale])]),
            "translations.{$this->locale}.slug",
        ]);

    $this->actingAs(categoryEditor(['categories.store']))
        ->post(route('categories.store'), ['translations' => [
            $this->locale => ['name' => 'News', 'slug' => 'news'],
            $this->other => ['name' => '', 'slug' => ''],
        ]])
        ->assertRedirect(route('categories.index'));

    $category = Category::query()->sole();
    expect($category->availableLocales())->toBe([$this->locale])
        ->and($category->translationFor($this->locale)->slug)->toBe('news');
});

test('a category locale is refused when it has only a name or a bad slug', function (array $translation, string $error): void {
    $this->actingAs(categoryEditor(['categories.store']))
        ->post(route('categories.store'), ['translations' => [
            $this->locale => ['name' => 'News', 'slug' => 'news'],
            $this->other => $translation,
        ]])
        ->assertSessionHasErrors(["translations.{$this->other}.slug" => __($error, ['locale' => $this->other])]);

    expect(Category::query()->count())->toBe(0);
})->with([
    'name without slug' => [['name' => 'Xəbər', 'slug' => ''], 'blog.errors.term_needs_name_and_slug'],
    'slug with spaces' => [['name' => 'Xəbər', 'slug' => 'two words'], 'blog.errors.invalid_slug'],
]);

test('a slug must be free in its locale but may repeat in another locale and on the same category', function (): void {
    $taken = Category::factory()->withName($this->locale, 'News', 'news')->create();

    $this->actingAs(categoryEditor(['categories.store']))
        ->post(route('categories.store'), ['translations' => [$this->locale => ['name' => 'More news', 'slug' => 'news']]])
        ->assertSessionHasErrors(["translations.{$this->locale}.slug" => __('blog.errors.category_slug_taken', ['slug' => 'news'])]);

    $this->actingAs(categoryEditor(['categories.store']))
        ->post(route('categories.store'), ['translations' => [
            $this->locale => ['name' => 'Other', 'slug' => 'other'],
            $this->other => ['name' => 'News', 'slug' => 'news'],
        ]])
        ->assertSessionHasNoErrors();

    $this->actingAs(categoryEditor(['categories.update']))
        ->put(route('categories.update', $taken), ['translations' => [$this->locale => ['name' => 'Newer', 'slug' => 'news']]])
        ->assertSessionHasNoErrors();

    expect($taken->fresh('translations')->translationFor($this->locale)->name)->toBe('Newer');
});

test('a rename clears the public post cache', function (): void {
    $category = Category::factory()->withName($this->locale, 'News', 'news')->create();
    $version = Cache::get('blog.public.version');

    $this->actingAs(categoryEditor(['categories.update']))
        ->put(route('categories.update', $category), ['translations' => [$this->locale => ['name' => 'Updates', 'slug' => 'news']]])
        ->assertRedirect(route('categories.index'));

    expect(Cache::get('blog.public.version'))->not->toBe($version);
});

test('deleting a category keeps its posts and removes its translations', function (): void {
    $category = Category::factory()->withName($this->locale, 'News', 'news')->create();
    $post = Post::factory()->create();
    $category->posts()->attach($post);
    $version = Cache::get('blog.public.version');

    $this->actingAs(categoryEditor(['categories.destroy']))
        ->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'));

    expect(Category::query()->count())->toBe(0)
        ->and($post->fresh()->categories)->toBeEmpty()
        ->and(DB::table('model_translations')->where('translatable_type', 'category')->count())->toBe(0)
        ->and(Cache::get('blog.public.version'))->not->toBe($version);
});
