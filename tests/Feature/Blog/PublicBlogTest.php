<?php

use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Models\Series;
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
