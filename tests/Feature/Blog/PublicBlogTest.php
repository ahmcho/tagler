<?php

use App\Models\User;
use App\Modules\Blog\Models\Category;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Models\Series;
use App\Modules\Blog\Models\Tag;
use App\Modules\Media\Models\Media;
use App\Modules\Settings\Enums\SettingKeyEnum;
use App\Modules\Settings\Services\Contracts\SettingServiceContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    $this->locale = config('app.locale');
});

test('a live post is served at /{locale}/blog/{slug} with its head values', function (): void {
    Post::factory()->withTranslation($this->locale, ['title' => 'Hello', 'slug' => 'hello'])->create(['view_count' => 3]);

    $this->get("/{$this->locale}/blog/hello")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('blog/public/show')
            ->where('page.title', 'Hello')
            ->where('page.seo.og_type', 'article')
            ->where('post.view_count', 3));
});

test('a draft or a missing post is a 404', function (): void {
    Post::factory()->draft()->withTranslation($this->locale, ['slug' => 'draft'])->create();

    $this->get("/{$this->locale}/blog/draft")->assertNotFound();
    $this->get("/{$this->locale}/blog/missing")->assertNotFound();
});

test('the list shows live posts newest first and 404s past the last page', function (): void {
    Post::factory()->withTranslation($this->locale, ['title' => 'Old', 'slug' => 'old'])->create(['publish_date' => now()->subDays(3)]);
    Post::factory()->withTranslation($this->locale, ['title' => 'New', 'slug' => 'new'])->create(['publish_date' => now()->subDay()]);
    Post::factory()->draft()->withTranslation($this->locale, ['slug' => 'hidden'])->create();

    $this->get("/{$this->locale}/blog")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('blog/public/index')
            ->where('page.path', 'blog')
            ->has('posts', 2)
            ->where('posts.0.title', 'New'));

    $this->get("/{$this->locale}/blog?page=5")->assertNotFound();
});

test('the series box counts only live parts', function (): void {
    $series = Series::factory()->withTitle($this->locale, 'Basics')->create();
    Post::factory()->withTranslation($this->locale, ['slug' => 'one'])->create(['series_id' => $series->id, 'series_position' => 1]);
    Post::factory()->draft()->withTranslation($this->locale, ['slug' => 'hidden'])->create(['series_id' => $series->id, 'series_position' => 2]);
    Post::factory()->withTranslation($this->locale, ['slug' => 'three'])->create(['series_id' => $series->id, 'series_position' => 3]);

    $this->get("/{$this->locale}/blog/three")
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.series.title', 'Basics')
            ->has('post.series.parts', 2)
            ->where('post.series.parts.1.current', true));
});

test('the active theme renders the blog with its blog templates', function (): void {
    ThemeFixtures::installDefault();
    app(ThemeServiceContract::class)->activate('default');
    Post::factory()->withTranslation($this->locale, ['slug' => 'hello', 'title' => 'Hello post'])->create();

    $this->get("/{$this->locale}/blog")
        ->assertOk()
        ->assertSee('<ul class="theme-default__posts">', false)
        ->assertSee('<a href="/'.$this->locale.'/blog/hello">Hello post</a>', false);
    $this->get("/{$this->locale}/blog/hello")
        ->assertOk()
        ->assertSee('<h1>Hello post</h1>', false)
        ->assertSee('<p class="theme-default__meta">', false);
});

describe('view count', function (): void {
    beforeEach(function (): void {
        $this->post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();
        $this->browser = ['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0'];
    });

    test('a visitor counts once per session and the post keeps its updated time', function (): void {
        $updatedAt = $this->post->updated_at;

        $this->withHeaders($this->browser)->get("/{$this->locale}/blog/hello")->assertOk();
        $this->withHeaders($this->browser)->get("/{$this->locale}/blog/hello")->assertOk();

        expect($this->post->fresh())->view_count->toBe(1)
            ->updated_at->toEqual($updatedAt);
    });

    test('bots, logged-in users and missing posts do not count', function (): void {
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get("/{$this->locale}/blog/hello");
        $this->actingAs(User::factory()->create())->withHeaders($this->browser)->get("/{$this->locale}/blog/hello");
        $this->withHeaders($this->browser)->get("/{$this->locale}/blog/missing")->assertNotFound();

        expect($this->post->fresh()->view_count)->toBe(0);
    });
});

test('the list and a post use the words of the requested locale', function (): void {
    $other = collect(config('app.supported_locales'))->pluck('code')->first(fn (string $code): bool => $code !== config('app.locale'));
    Post::factory()->withTranslation($other, ['slug' => 'salam'])->create();

    $this->get("/{$other}/blog")->assertInertia(fn (Assert $page) => $page
        ->where('page.title', trans('blog.public.index_title', [], $other))
        ->where('labels.read_more', trans('blog.public.read_more', [], $other)));
    $this->get("/{$other}/blog/salam")->assertInertia(fn (Assert $page) => $page
        ->where('labels.about_author', trans('blog.public.about_author', [], $other)));
});

test('the Russian view label uses the right plural form', function (int $count, string $label): void {
    expect(trans_choice('blog.public.views', $count, ['count' => $count], 'ru'))->toBe($label);
})->with([
    [1, '1 просмотр'],
    [2, '2 просмотра'],
    [5, '5 просмотров'],
    [21, '21 просмотр'],
]);

test('a post shows its cover and its author box with the avatar and the bio of the locale', function (): void {
    $author = User::factory()->create(['name' => 'Aysel']);
    $author->syncTranslations([$this->locale => ['bio' => 'Writes code.']]);
    $author->attachSingle(User::AVATAR_COLLECTION, Media::factory()->public()->create(['mime_type' => 'image/png', 'alt_text' => '']));
    $post = Post::factory()->withTranslation($this->locale, ['title' => 'Hello', 'slug' => 'hello'])->create(['author_id' => $author->id]);
    $post->attachSingle(Post::COVER_COLLECTION, Media::factory()->public()->create(['mime_type' => 'image/png', 'alt_text' => 'A green field']));

    $this->get("/{$this->locale}/blog/hello")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.cover.alt', 'A green field')
            ->where('post.author.name', 'Aysel')
            ->where('post.author.bio', 'Writes code.')
            ->where('post.author.avatar.alt', 'Aysel')
            ->whereType('post.author.avatar.url', 'string'));
});

describe('categories and tags', function (): void {
    beforeEach(function (): void {
        $this->other = collect(config('app.supported_locales'))->pluck('code')->first(fn (string $code): bool => $code !== $this->locale);
    });

    test('a category page lists its live posts with the blog list template and its own URLs', function (): void {
        $category = Category::factory()->withName($this->locale, 'News', 'news')->withName($this->other, 'Xəbər', 'xeber')->create();
        $category->posts()->attach([
            Post::factory()->withTranslation($this->locale, ['title' => 'In', 'slug' => 'in'])->create()->id,
            Post::factory()->draft()->withTranslation($this->locale, ['slug' => 'draft'])->create()->id,
        ]);
        Post::factory()->withTranslation($this->locale, ['slug' => 'out'])->create();
        $base = rtrim(config('app.url'), '/');

        $this->get("/{$this->locale}/blog/category/news")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('blog/public/index')
                ->where('page.title', 'News')
                ->where('page.path', 'blog/category/news')
                ->where('page.canonical_url', "{$base}/{$this->locale}/blog/category/news")
                ->where('page.alternates', fn ($alternates) => collect($alternates)->pluck('url')->contains("{$base}/{$this->other}/blog/category/xeber"))
                ->has('posts', 1)
                ->where('posts.0.title', 'In'));
    });

    test('a category or tag page is a 404 for an unknown slug, a slug of another locale or a page past the end', function (): void {
        Category::factory()->withName($this->other, 'Xəbər', 'xeber')->create();
        Tag::factory()->withName($this->locale, 'PHP', 'php')->create();

        $this->get("/{$this->locale}/blog/category/xeber")->assertNotFound();
        $this->get("/{$this->locale}/blog/category/missing")->assertNotFound();
        $this->get("/{$this->locale}/blog/tag/php?page=2")->assertNotFound();
        $this->get("/{$this->locale}/blog/tag/php")->assertOk();
    });

    test('a tag page lists only the posts with the tag and pages within the tag path', function (): void {
        app(SettingServiceContract::class)->setMany([SettingKeyEnum::BlogPostsPerPage->value => '1']);
        $tag = Tag::factory()->withName($this->locale, 'PHP', 'php')->create();
        $tag->posts()->attach([
            Post::factory()->withTranslation($this->locale, ['slug' => 'one'])->create()->id,
            Post::factory()->withTranslation($this->locale, ['slug' => 'two'])->create()->id,
        ]);
        Post::factory()->withTranslation($this->locale, ['slug' => 'untagged'])->create();

        $this->get("/{$this->locale}/blog/tag/php")
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts', 1)
                ->where('pagination.last_page', 2)
                ->where('pagination.next_url', "/{$this->locale}/blog/tag/php?page=2"));
    });

    test('a post links the categories and tags that exist in its locale', function (): void {
        $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();
        $post->categories()->attach([
            Category::factory()->withName($this->locale, 'News', 'news')->create()->id,
            Category::factory()->withName($this->other, 'Xəbər', 'xeber')->create()->id,
        ]);
        $post->tags()->attach(Tag::factory()->withName($this->locale, 'PHP', 'php')->create());

        $this->get("/{$this->locale}/blog/hello")
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.categories', [['name' => 'News', 'url' => "/{$this->locale}/blog/category/news"]])
                ->where('post.tags', [['name' => 'PHP', 'url' => "/{$this->locale}/blog/tag/php"]]));
    });
});

describe('related posts', function (): void {
    test('related posts rank by shared tags, then shared categories, then newest, and skip what a visitor cannot read', function (): void {
        [$php, $laravel] = Tag::factory()->count(2)->create()->all();
        $news = Category::factory()->create();
        $make = fn (string $slug, int $daysAgo, array $tags = [], array $categories = [], ?Post $post = null): Post => tap(
            $post ?? Post::factory()->withTranslation($this->locale, ['title' => $slug, 'slug' => $slug])->create(['publish_date' => now()->subDays($daysAgo)->toDateString()]),
            function (Post $post) use ($tags, $categories): void {
                $post->tags()->attach(collect($tags)->pluck('id'));
                $post->categories()->attach(collect($categories)->pluck('id'));
            },
        );

        $current = $make('current', 1, [$php, $laravel], [$news]);
        $make('one-tag-old', 20, [$php]);
        $make('two-tags', 30, [$php, $laravel]);
        $make('one-tag-and-category', 25, [$php], [$news]);
        $make('newest-unrelated', 2);
        $make('draft-two-tags', 3, [$php, $laravel], [], Post::factory()->draft()->withTranslation($this->locale, ['slug' => 'draft-two-tags'])->create());

        $this->get("/{$this->locale}/blog/current")
            ->assertInertia(fn (Assert $page) => $page->where('post.related', fn ($related) => collect($related)->pluck('title')->all() === ['two-tags', 'one-tag-and-category', 'one-tag-old']));

        $current->tags()->detach();
        $current->categories()->detach();

        $this->get("/{$this->locale}/blog/current")
            ->assertInertia(fn (Assert $page) => $page->where('post.related', fn ($related) => collect($related)->pluck('title')->all() === ['newest-unrelated', 'one-tag-old', 'one-tag-and-category']));
    });

    test('previous and next follow the list order and keep a fixed order for posts with the same publish moment', function (): void {
        $at = ['publish_date' => now()->subDays(2)->toDateString(), 'publish_time' => '10:00'];
        $older = Post::factory()->withTranslation($this->locale, ['title' => 'Older', 'slug' => 'older'])->create([...$at, 'publish_date' => now()->subDays(5)->toDateString()]);
        $first = Post::factory()->withTranslation($this->locale, ['title' => 'Same A', 'slug' => 'same-a'])->create($at);
        $second = Post::factory()->withTranslation($this->locale, ['title' => 'Same B', 'slug' => 'same-b'])->create($at);
        Post::factory()->draft()->withTranslation($this->locale, ['slug' => 'draft'])->create();
        Post::factory()->withTranslation($this->locale, ['title' => 'Newer', 'slug' => 'newer'])->create();

        $this->get("/{$this->locale}/blog/same-a")
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.previous.title', 'Older')
                ->where('post.next.title', 'Same B'));

        $this->get("/{$this->locale}/blog/same-b")
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.previous.title', 'Same A')
                ->where('post.next.title', 'Newer'));

        $this->get("/{$this->locale}/blog/older")
            ->assertInertia(fn (Assert $page) => $page->where('post.previous', null)->where('post.next.title', 'Same A'));

        expect($first->id)->toBeLessThan($second->id)->and($older->id)->toBeLessThan($first->id);
    });
});

describe('feed and article head', function (): void {
    beforeEach(function (): void {
        $this->other = collect(config('app.supported_locales'))->pluck('code')->first(fn (string $code): bool => $code !== $this->locale);
    });

    test('the feed lists the 20 newest live posts of the locale with their excerpt only', function (): void {
        foreach (range(1, 21) as $day) {
            Post::factory()->withTranslation($this->locale, ['title' => "Post {$day}", 'slug' => "post-{$day}", 'excerpt' => "Short {$day}", 'body' => '<p>Secret body</p>'])
                ->create(['publish_date' => now()->subDays($day)]);
        }
        Post::factory()->draft()->withTranslation($this->locale, ['title' => 'Draft', 'slug' => 'draft'])->create();
        Post::factory()->withTranslation($this->other, ['title' => 'Elsewhere', 'slug' => 'elsewhere'])->create();

        $response = $this->get("/{$this->locale}/blog/feed.xml")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $channel = simplexml_load_string($response->getContent())->channel;

        expect($channel->item)->toHaveCount(20)
            ->and((string) $channel->item[0]->title)->toBe('Post 1')
            ->and((string) $channel->item[0]->link)->toBe(rtrim(config('app.url'), '/')."/{$this->locale}/blog/post-1")
            ->and((string) $channel->item[0]->description)->toBe('Short 1')
            ->and($response->getContent())->not->toContain('Post 21')->not->toContain('Draft')->not->toContain('Elsewhere')->not->toContain('Secret body');
    });

    test('a post page has its article tags and BlogPosting once in the head, escaped', function (): void {
        $author = User::factory()->create(['name' => 'Aysel']);
        $post = Post::factory()->withTranslation($this->locale, ['title' => 'Hi </script><b>x', 'slug' => 'hello', 'excerpt' => 'Short'])->create(['author_id' => $author->id]);
        $post->categories()->attach([
            Category::factory()->withName($this->locale, 'Zebra', 'zebra')->create()->id,
            Category::factory()->withName($this->locale, 'Apple', 'apple')->create()->id,
        ]);
        $post->tags()->attach(Tag::factory()->withName($this->locale, 'PHP', 'php')->create());

        $response = $this->get("/{$this->locale}/blog/hello")
            ->assertInertia(fn (Assert $page) => $page
                ->where('page.article.author', 'Aysel')
                ->where('page.article.section', 'Apple')
                ->where('page.article.tags', ['PHP'])
                ->where('page.json_ld.@type', 'BlogPosting')
                ->where('page.json_ld.headline', 'Hi </script><b>x')
                ->where('page.json_ld.author.name', 'Aysel')
                ->where('page.feed.url', rtrim(config('app.url'), '/')."/{$this->locale}/blog/feed.xml"));
        $html = $response->getContent();

        expect(substr_count($html, 'application/rss+xml'))->toBe(1)
            ->and(substr_count($html, 'application/ld+json'))->toBe(1)
            ->and(substr_count($html, 'property="article:section"'))->toBe(1)
            ->and($html)->not->toContain('</script><b>x');
    });

    test('a list page links the feed and has no article tags', function (): void {
        $this->get("/{$this->locale}/blog")
            ->assertInertia(fn (Assert $page) => $page
                ->has('page.feed.url')
                ->missing('page.article')
                ->missing('page.json_ld'));
    });
});
