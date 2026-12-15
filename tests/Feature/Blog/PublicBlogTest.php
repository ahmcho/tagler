<?php

use App\Models\User;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Models\Series;
use App\Modules\Media\Models\Media;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Inertia\Testing\AssertableInertia as Assert;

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
    app(ThemeServiceContract::class)->activate('default');
    Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();

    expect($this->get("/{$this->locale}/blog")->viewData('page')['component'])->toBe('theme/default/blog.index')
        ->and($this->get("/{$this->locale}/blog/hello")->viewData('page')['component'])->toBe('theme/default/blog.post');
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
