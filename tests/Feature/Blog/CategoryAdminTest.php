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

test('the list sends the message of the last action', function (): void {
    $this->actingAs(categoryEditor(['categories.index']))
        ->withSession(['status' => 'Saved.'])
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page->where('status', 'Saved.'));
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

describe('category tree', function (): void {
    /**
     * Creates News → Sport → Football, and Culture as a second root.
     */
    beforeEach(function (): void {
        $this->news = Category::factory()->withName($this->locale, 'News', 'news')->create();
        $this->sport = Category::factory()->childOf($this->news)->withName($this->locale, 'Sport', 'sport')->create();
        $this->football = Category::factory()->childOf($this->sport)->withName($this->locale, 'Football', 'football')->create();
        $this->culture = Category::factory()->withName($this->locale, 'Culture', 'culture')->create();
        $this->payload = fn (string $name, array $extra = []): array => [
            'translations' => [$this->locale => ['name' => $name, 'slug' => Str::slug($name)]],
            ...$extra,
        ];
    });

    test('the list shows every category in tree order with its depth and path', function (): void {
        $this->actingAs(categoryEditor(['categories.index']))
            ->get(route('categories.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.data', fn ($rows): bool => collect($rows)->map(fn (array $row): array => [$row['path'], $row['depth'], $row['parent_id']])->all() === [
                    ['News', 0, null],
                    ['News → Sport', 1, $this->news->id],
                    ['News → Sport → Football', 2, $this->sport->id],
                    ['Culture', 0, null],
                ]));
    });

    test('a new category goes under the chosen parent', function (): void {
        $this->actingAs(categoryEditor(['categories.store']))
            ->post(route('categories.store'), ($this->payload)('Theatre', ['parent_id' => $this->culture->id]))
            ->assertSessionHasNoErrors();

        expect($this->culture->children()->count())->toBe(1)
            ->and(Category::query()->isBroken())->toBeFalse();
    });

    test('an update moves the category only when it names a parent', function (): void {
        $user = categoryEditor(['categories.update']);

        $this->actingAs($user)->put(route('categories.update', $this->sport), ($this->payload)('Sport'))->assertSessionHasNoErrors();
        expect($this->sport->fresh()->parent_id)->toBe($this->news->id);

        $this->actingAs($user)->put(route('categories.update', $this->sport), ($this->payload)('Sport', ['parent_id' => $this->culture->id]))->assertSessionHasNoErrors();
        expect($this->sport->fresh()->parent_id)->toBe($this->culture->id)
            ->and($this->football->fresh()->ancestors()->count())->toBe(2);

        $this->actingAs($user)->put(route('categories.update', $this->sport), ($this->payload)('Sport', ['parent_id' => null]))->assertSessionHasNoErrors();
        expect($this->sport->fresh()->parent_id)->toBeNull()
            ->and(Category::query()->isBroken())->toBeFalse();
    });

    test('a category cannot move under itself or its descendant', function (string $parent): void {
        $this->actingAs(categoryEditor(['categories.update']))
            ->put(route('categories.update', $this->news), ($this->payload)('News', ['parent_id' => $this->{$parent}->id]))
            ->assertSessionHasErrors(['parent_id' => __('blog.errors.category_parent_in_branch')]);

        expect($this->news->fresh()->parent_id)->toBeNull();
    })->with(['itself' => 'news', 'a grandchild' => 'football']);

    test('a category with children cannot be deleted', function (): void {
        $this->actingAs(categoryEditor(['categories.destroy']))
            ->from(route('categories.index'))
            ->delete(route('categories.destroy', $this->news))
            ->assertRedirect(route('categories.index'))
            ->assertInertiaFlash('toast.message', __('blog.errors.category_has_children'));

        expect(Category::query()->count())->toBe(4);
    });

    test('the parent search shows paths and leaves out the branch of the edited category', function (): void {
        $names = fn (array $query): array => $this->actingAs(categoryEditor(['categories.index']))
            ->getJson(route('categories.parent-search', $query))
            ->assertOk()
            ->json('data.*.name');

        expect($names([]))->toBe(['News', 'News → Sport', 'News → Sport → Football', 'Culture'])
            ->and($names(['category' => $this->sport->id]))->toBe(['News', 'Culture'])
            ->and($names(['q' => 'foot']))->toBe(['News → Sport → Football']);
    });

    test('a reorder saves the order and the parents of the whole tree', function (): void {
        $this->actingAs(categoryEditor(['categories.update']))
            ->put(route('categories.reorder'), ['nodes' => [
                ['id' => $this->culture->id, 'parent_id' => null],
                ['id' => $this->football->id, 'parent_id' => $this->culture->id],
                ['id' => $this->news->id, 'parent_id' => null],
                ['id' => $this->sport->id, 'parent_id' => null],
            ]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('blog.messages.categories_reordered'));

        expect(Category::query()->orderBy('_lft')->pluck('parent_id', 'id')->all())->toBe([
            $this->culture->id => null,
            $this->football->id => $this->culture->id,
            $this->news->id => null,
            $this->sport->id => null,
        ])->and(Category::query()->isBroken())->toBeFalse();
    });

    test('a reorder is refused when it misses a category or holds a cycle', function (Closure $nodes): void {
        $this->actingAs(categoryEditor(['categories.update']))
            ->put(route('categories.reorder'), ['nodes' => $nodes->call($this)])
            ->assertSessionHasErrors(['nodes' => __('blog.errors.category_tree_mismatch')]);

        expect($this->football->fresh()->parent_id)->toBe($this->sport->id);
    })->with([
        'missing category' => [fn (): array => [['id' => $this->news->id, 'parent_id' => null]]],
        'cycle' => [fn (): array => [
            ['id' => $this->news->id, 'parent_id' => null],
            ['id' => $this->sport->id, 'parent_id' => $this->football->id],
            ['id' => $this->football->id, 'parent_id' => $this->sport->id],
            ['id' => $this->culture->id, 'parent_id' => null],
        ]],
    ]);

    test('a reorder needs the update permission', function (): void {
        $this->actingAs(categoryEditor(['categories.index', 'categories.store']))
            ->put(route('categories.reorder'), ['nodes' => [['id' => $this->news->id, 'parent_id' => null]]])
            ->assertForbidden();
    });

    test('the post form names a picked category by its path', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'match'])->create();
        $post->categories()->attach($this->football);

        $this->actingAs(categoryEditor(['blog.index', 'blog.update']))
            ->get(route('posts.edit', $post))
            ->assertInertia(fn (Assert $page) => $page->where('model.categories.0.label', 'News → Sport → Football'));
    });
});
