<?php

use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Models\SeoMeta;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->locale = config('app.locale');
});

function blogAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

/**
 * @param  list<string>  $permissions
 */
function blogEditor(array $permissions): User
{
    $role = Role::create(['name' => 'Blog '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * A valid store or update payload. Each locale starts blank, and the default locale gets a title and slug.
 *
 * @param  array<string, mixed>  $fields  Post fields
 * @param  array<string, array<string, mixed>>  $translations  Locale => translation fields
 * @return array<string, mixed>
 */
function postPayload(array $fields = [], array $translations = []): array
{
    $locales = array_column(config('app.supported_locales'), 'code');
    $blank = array_fill_keys($locales, ['title' => null, 'slug' => null, 'excerpt' => null, 'body' => null]);
    $blank[config('app.locale')] = ['title' => 'Hello', 'slug' => 'hello'];

    foreach ($translations as $locale => $values) {
        $blank[$locale] = [...$blank[$locale] ?? [], ...$values];
    }

    return ['status' => 'published', 'publish_date' => '2026-01-10', 'publish_time' => '09:00', 'translations' => $blank, ...$fields];
}

function shareableImage(): Media
{
    return Media::factory()->public()->create(['mime_type' => 'image/png', 'size' => 1000]);
}

describe('access', function (): void {
    test('guests are redirected to the login page', function (): void {
        $this->get(route('posts.index'))->assertRedirect(route('login'));
    });

    test('a user without the blog permissions is forbidden', function (string $route): void {
        $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
    })->with(['posts.index', 'posts.create', 'posts.authors-search', 'posts.series-search']);

    test('publishing needs blog.publish', function (): void {
        $post = Post::factory()->draft()->withTranslation()->create();

        $this->actingAs(blogEditor(['blog.index', 'blog.update']))
            ->post(route('posts.publish', $post))
            ->assertForbidden();

        $this->actingAs(blogEditor(['blog.index', 'blog.publish']))
            ->post(route('posts.publish', $post))
            ->assertRedirect();

        expect($post->fresh()->status)->toBe(PostStatusEnum::Published)
            ->and($post->fresh()->publish_date)->not->toBeNull();
    });
});

describe('store and update', function (): void {
    test('an editor creates a post with a sanitised body, a cover, an author and a revision', function (): void {
        $editor = blogEditor(['blog.store']);
        $cover = shareableImage();

        $this->actingAs($editor)
            ->post(route('posts.store'), postPayload(['cover' => $cover->uuid, 'author_id' => $editor->id], [
                $this->locale => ['excerpt' => 'Short', 'body' => '<p>Hi</p><script>alert(1)</script>'],
            ]))
            ->assertRedirect(route('posts.index'))
            ->assertSessionHasNoErrors();

        $post = Post::query()->sole()->load('translations');
        $revision = PostRevision::query()->sole();

        expect($post->translationFor($this->locale)->body)->toBe('<p>Hi</p>')
            ->and($post->translationFor($this->locale)->excerpt)->toBe('Short')
            ->and($post->author_id)->toBe($editor->id)
            ->and($post->coverImage()?->is($cover))->toBeTrue()
            ->and($revision->user_id)->toBe($editor->id)
            ->and($revision->snapshot['cover'])->toBe($cover->uuid)
            ->and($revision->snapshot['author_id'])->toBe($editor->id)
            ->and($revision->snapshot['translations'][$this->locale]['meta'])->toBeArray();
    });

    test('the default locale needs a title and a slug in the slug format', function (array $translation, string $errorKey): void {
        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload([], [$this->locale => $translation]))
            ->assertSessionHasErrors("translations.{$this->locale}.{$errorKey}");
    })->with([
        'no title' => [['title' => null], 'title'],
        'no slug' => [['slug' => null], 'slug'],
        'bad slug' => [['slug' => 'Not A Slug'], 'slug'],
    ]);

    test('another locale needs both a title and a slug when any field is filled', function (): void {
        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload([], ['az' => ['title' => 'Salam']]))
            ->assertSessionHasErrors('translations.az.slug');
    });

    test('a slug is free per locale', function (): void {
        Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();

        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload())
            ->assertSessionHasErrors(["translations.{$this->locale}.slug" => __('blog.errors.slug_taken', ['slug' => 'hello'])]);

        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload([], [$this->locale => ['slug' => 'other'], 'az' => ['title' => 'Salam', 'slug' => 'hello']]))
            ->assertSessionHasNoErrors();
    });

    test('updating keeps the slug of the post itself', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();

        $this->actingAs(blogAdmin())
            ->put(route('posts.update', $post), postPayload([], [$this->locale => ['title' => 'Renamed']]))
            ->assertSessionHasNoErrors();

        expect($post->load('translations')->translationFor($this->locale)->title)->toBe('Renamed');
    });

    test('a body-only edit moves the modified time of the post', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['title' => 'Hello', 'slug' => 'hello'])
            ->create(['status' => 'published', 'publish_date' => '2026-01-10', 'publish_time' => '09:00', 'updated_at' => now()->subDay()]);
        $before = $post->updated_at;

        $this->actingAs(blogAdmin())
            ->put(route('posts.update', $post), postPayload([], [$this->locale => ['body' => '<p>New body</p>']]))
            ->assertSessionHasNoErrors();

        expect($post->refresh()->updated_at->greaterThan($before))->toBeTrue();
    });

    test('the cover must be a shareable image', function (): void {
        $private = Media::factory()->create(['mime_type' => 'image/png', 'size' => 1000]);

        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload(['cover' => $private->uuid]))
            ->assertSessionHasErrors('cover');
    });

    test('a scheduled post needs a publish time in the future', function (): void {
        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload(['status' => 'scheduled', 'publish_date' => '2020-01-01', 'publish_time' => '10:00']))
            ->assertSessionHasErrors('publish_time');
    });

    test('clearing a locale removes its translation and its meta, and an empty cover removes the cover', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->withTranslation('az', ['slug' => 'salam'])->create();
        $post->attachSingle(MediaCollectionEnum::CoverCollection->value, shareableImage());
        SeoMeta::factory()->for($post, 'metable')->create(['locale' => 'az']);

        $this->actingAs(blogAdmin())
            ->put(route('posts.update', $post), postPayload(['cover' => null]))
            ->assertSessionHasNoErrors();

        expect($post->load('translations')->availableLocales())->toBe([$this->locale])
            ->and($post->fresh()->coverImage())->toBeNull();
        $this->assertDatabaseMissing('seo_meta', ['metable_type' => 'post', 'metable_id' => $post->id, 'locale' => 'az']);
    });

    test('only the newest revisions up to the configured number are kept', function (): void {
        config(['modules.blog.revisions.keep' => 2]);
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();

        foreach (['One', 'Two', 'Three'] as $title) {
            $this->actingAs(blogAdmin())->put(route('posts.update', $post), postPayload([], [$this->locale => ['title' => $title]]));
        }

        expect(PostRevision::query()->where('post_id', $post->id)->orderBy('id')->get()->map(fn (PostRevision $revision) => $revision->snapshot['translations'][$this->locale]['title'])->all())
            ->toBe(['Two', 'Three']);
    });
});

describe('series order', function (): void {
    /**
     * @return list<int|null>
     */
    function partOrder(Series $series): array
    {
        return Post::query()->where('series_id', $series->id)->orderBy('series_position')->pluck('id')->all();
    }

    test('a post joining a series goes after the parts published before it and the later parts move down', function (): void {
        $series = Series::factory()->withTitle()->create();
        $first = Post::factory()->create(['series_id' => $series->id, 'series_position' => 1, 'publish_date' => '2026-01-01']);
        $third = Post::factory()->create(['series_id' => $series->id, 'series_position' => 2, 'publish_date' => '2026-03-01']);

        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload(['series_id' => $series->id, 'publish_date' => '2026-02-01']))
            ->assertSessionHasNoErrors();

        $second = Post::query()->latest('id')->first();

        expect(partOrder($series))->toBe([$first->id, $second->id, $third->id])
            ->and(Post::query()->where('series_id', $series->id)->orderBy('series_position')->pluck('series_position')->all())->toBe([1, 2, 3]);
    });

    test('a requested position wins over the publish date', function (): void {
        $series = Series::factory()->withTitle()->create();
        $first = Post::factory()->create(['series_id' => $series->id, 'series_position' => 1, 'publish_date' => '2026-01-01']);

        $this->actingAs(blogAdmin())
            ->post(route('posts.store'), postPayload(['series_id' => $series->id, 'series_position' => 1, 'publish_date' => '2026-02-01']))
            ->assertSessionHasNoErrors();

        expect(partOrder($series))->toBe([Post::query()->latest('id')->value('id'), $first->id]);
    });

    test('a post that stays in its series keeps its place, and one that leaves closes the gap', function (): void {
        $series = Series::factory()->withTitle()->create();
        $first = Post::factory()->withTranslation($this->locale, ['slug' => 'first'])->create(['series_id' => $series->id, 'series_position' => 1, 'publish_date' => '2026-05-01']);
        $second = Post::factory()->create(['series_id' => $series->id, 'series_position' => 2, 'publish_date' => '2026-01-01']);

        $this->actingAs(blogAdmin())
            ->put(route('posts.update', $first), postPayload(['series_id' => $series->id], [$this->locale => ['slug' => 'first']]))
            ->assertSessionHasNoErrors();

        expect(partOrder($series))->toBe([$first->id, $second->id]);

        $this->actingAs(blogAdmin())
            ->put(route('posts.update', $first), postPayload(['series_id' => null], [$this->locale => ['slug' => 'first']]))
            ->assertSessionHasNoErrors();

        expect($first->fresh()->series_position)->toBeNull()
            ->and($second->fresh()->series_position)->toBe(1);
    });

    test('deleting a part renumbers the rest', function (): void {
        $series = Series::factory()->withTitle()->create();
        $first = Post::factory()->create(['series_id' => $series->id, 'series_position' => 1]);
        $second = Post::factory()->create(['series_id' => $series->id, 'series_position' => 2]);

        $this->actingAs(blogAdmin())->delete(route('posts.destroy', $first))->assertRedirect(route('posts.index'));

        expect($second->fresh()->series_position)->toBe(1);
    });
});

describe('search', function (): void {
    test('the author search returns matching users by name', function (): void {
        User::factory()->create(['name' => 'Aysel Writer']);

        $this->actingAs(blogEditor(['blog.index']))
            ->getJson(route('posts.authors-search', ['q' => 'aysel']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Aysel Writer')
            ->assertJsonMissingPath('data.0.email');
    });

    test('the series search matches the default-locale title', function (): void {
        $series = Series::factory()->withTitle(config('app.locale'), 'Laravel basics')->create();
        Series::factory()->withTitle(config('app.locale'), 'Cooking')->create();

        $this->actingAs(blogEditor(['blog.index']))
            ->getJson(route('posts.series-search', ['q' => 'laravel']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', ['id' => $series->id, 'name' => 'Laravel basics']);
    });
});

test('the scheduler command publishes scheduled posts whose time has passed', function (): void {
    $due = Post::factory()->scheduled()->create(['publish_date' => now()->subDay()->toDateString()]);
    $later = Post::factory()->scheduled()->create();

    $this->artisan('tagler:blog:publish-scheduled')->assertSuccessful();

    expect($due->fresh()->status)->toBe(PostStatusEnum::Published)
        ->and($later->fresh()->status)->toBe(PostStatusEnum::Scheduled);
});

describe('pages', function (): void {
    test('the list shows each post with its default-locale title, author and series part', function (): void {
        $author = User::factory()->create(['name' => 'Aysel']);
        $series = Series::factory()->withTitle(config('app.locale'), 'Basics')->create();
        Post::factory()->withTranslation(config('app.locale'), ['title' => 'Hello'])->create(['author_id' => $author->id, 'series_id' => $series->id, 'series_position' => 2]);

        $this->actingAs(blogEditor(['blog.index']))
            ->get(route('posts.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/index')
                ->has('posts.data', 1)
                ->where('posts.data.0.title', 'Hello')
                ->where('posts.data.0.author', 'Aysel')
                ->where('posts.data.0.series', 'Basics')
                ->where('posts.data.0.series_position', 2)
                ->where('posts.data.0.can.update', false));
    });

    test('the list filters by author and echoes the chosen author', function (): void {
        $author = User::factory()->create(['name' => 'Aysel']);
        Post::factory()->withTranslation()->create(['author_id' => $author->id]);
        Post::factory()->withTranslation()->create();

        $this->actingAs(blogEditor(['blog.index']))
            ->get(route('posts.index', ['author_id' => $author->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('selectedAuthor', ['value' => $author->id, 'label' => 'Aysel']));
    });

    test('a new post starts as a draft by the current user', function (): void {
        $editor = blogEditor(['blog.store']);

        $this->actingAs($editor)
            ->get(route('posts.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/create')
                ->where('model.status', 'draft')
                ->where('model.author', ['value' => $editor->id, 'label' => $editor->name])
                ->has("model.translations.{$this->locale}.meta"));
    });

    test('the edit form opens a revision with its values and rejects another post\'s revision', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello', 'title' => 'Now'])->create();
        $revision = PostRevision::factory()->create(['post_id' => $post->id, 'snapshot' => [
            'status' => 'draft', 'author_id' => null, 'series_id' => null, 'series_position' => null, 'cover' => null,
            'translations' => [$this->locale => ['title' => 'Before', 'slug' => 'hello', 'meta' => ['seo_title' => 'Old meta']]],
        ]]);
        $foreign = PostRevision::factory()->create(['post_id' => Post::factory()->create()->id]);

        $this->actingAs(blogEditor(['blog.update']))
            ->get(route('posts.edit', [$post, 'revision' => $revision->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/edit')
                ->where("model.translations.{$this->locale}.title", 'Before')
                ->where("model.translations.{$this->locale}.meta.seo_title", 'Old meta')
                ->where('loadedRevision.id', $revision->id));

        $this->actingAs(blogEditor(['blog.update']))
            ->get(route('posts.edit', [$post, 'revision' => $foreign->id]))
            ->assertNotFound();
    });

    test('a cover that can no longer be shared is left out of the edit form', function (): void {
        $post = Post::factory()->withTranslation()->create();
        $post->attachSingle(MediaCollectionEnum::CoverCollection->value, Media::factory()->create(['mime_type' => 'image/png']));

        $this->actingAs(blogEditor(['blog.update']))
            ->get(route('posts.edit', $post))
            ->assertInertia(fn (Assert $page) => $page->where('model.cover', null));
    });
});

describe('categories and tags', function (): void {
    test('a save syncs the categories and tags, records them in the revision and shows them in the form', function (): void {
        [$news, $guides] = [Category::factory()->withName($this->locale, 'News')->create(), Category::factory()->withName($this->locale, 'Guides')->create()];
        $php = Tag::factory()->withName($this->locale, 'PHP')->create();
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();
        $post->categories()->attach($guides);

        $this->actingAs(blogEditor(['blog.update']))
            ->put(route('posts.update', $post), postPayload(['category_ids' => [$news->id], 'tag_ids' => [$php->id]]))
            ->assertSessionHasNoErrors();

        expect($post->categories()->pluck('categories.id')->all())->toBe([$news->id])
            ->and($post->tags()->pluck('tags.id')->all())->toBe([$php->id])
            ->and(PostRevision::query()->where('post_id', $post->id)->latest('id')->first()->snapshot)
            ->category_ids->toBe([$news->id])
            ->tag_ids->toBe([$php->id]);

        $this->actingAs(blogEditor(['blog.update']))
            ->get(route('posts.edit', $post))
            ->assertInertia(fn (Assert $page) => $page
                ->where('model.categories', [['value' => $news->id, 'label' => 'News']])
                ->where('model.tags', [['value' => $php->id, 'label' => 'PHP']]));
    });

    test('a save without the lists clears them and unknown ids are refused', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();
        $post->tags()->attach(Tag::factory()->create());

        $this->actingAs(blogEditor(['blog.update']))
            ->put(route('posts.update', $post), postPayload(['category_ids' => [999999], 'tag_ids' => [999999]]))
            ->assertSessionHasErrors(['category_ids.0', 'tag_ids.0']);

        $this->actingAs(blogEditor(['blog.update']))
            ->put(route('posts.update', $post), postPayload())
            ->assertSessionHasNoErrors();

        expect($post->tags()->count())->toBe(0);
    });

    test('a revision without lists, or with a deleted tag, opens with what still exists', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();
        $tag = Tag::factory()->withName($this->locale, 'PHP')->create();
        $snapshot = ['status' => 'draft', 'translations' => [$this->locale => ['title' => 'Before', 'slug' => 'hello']]];
        $old = PostRevision::factory()->create(['post_id' => $post->id, 'snapshot' => $snapshot]);
        $withDeleted = PostRevision::factory()->create(['post_id' => $post->id, 'snapshot' => [...$snapshot, 'tag_ids' => [$tag->id, 999999]]]);

        $this->actingAs(blogEditor(['blog.update']))
            ->get(route('posts.edit', [$post, 'revision' => $old->id]))
            ->assertInertia(fn (Assert $page) => $page->where('model.categories', [])->where('model.tags', []));

        $this->actingAs(blogEditor(['blog.update']))
            ->get(route('posts.edit', [$post, 'revision' => $withDeleted->id]))
            ->assertInertia(fn (Assert $page) => $page->where('model.tags', [['value' => $tag->id, 'label' => 'PHP']]));
    });

    test('the list filters by category and by tag and echoes the choice', function (): void {
        $category = Category::factory()->withName($this->locale, 'News')->create();
        $tag = Tag::factory()->withName($this->locale, 'PHP')->create();
        $inCategory = Post::factory()->withTranslation()->create();
        $tagged = Post::factory()->withTranslation()->create();
        Post::factory()->withTranslation()->create();
        $category->posts()->attach($inCategory);
        $tag->posts()->attach($tagged);

        $this->actingAs(blogEditor(['blog.index']))
            ->get(route('posts.index', ['category_id' => $category->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $inCategory->id)
                ->where('selectedCategory', ['value' => $category->id, 'label' => 'News']));

        $this->actingAs(blogEditor(['blog.index']))
            ->get(route('posts.index', ['tag_id' => $tag->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $tagged->id)
                ->where('selectedTag', ['value' => $tag->id, 'label' => 'PHP']));
    });

    test('the category and tag searches match the default-locale name', function (): void {
        $category = Category::factory()->withName($this->locale, 'Laravel news')->create();
        Category::factory()->withName($this->locale, 'Cooking')->create();
        $tag = Tag::factory()->withName($this->locale, 'Laravel')->create();

        $this->actingAs(blogEditor(['blog.index']))
            ->getJson(route('posts.categories-search', ['q' => 'laravel']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', ['id' => $category->id, 'name' => 'Laravel news']);

        $this->actingAs(blogEditor(['blog.index']))
            ->getJson(route('posts.tags-search', ['q' => 'lara']))
            ->assertJsonPath('data.0', ['id' => $tag->id, 'name' => 'Laravel']);
    });
});
