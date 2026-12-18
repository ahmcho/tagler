<?php

use Illuminate\Database\QueryException;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Services\MediaUrlService;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

test('a post is live only when published or scheduled and its publish time has passed', function (string $state, bool $live): void {
    $post = match ($state) {
        'published' => Post::factory()->make(),
        'published-no-date' => Post::factory()->make(['publish_date' => null, 'publish_time' => null]),
        'draft' => Post::factory()->draft()->make(),
        'scheduled-future' => Post::factory()->scheduled()->make(),
        'scheduled-past' => Post::factory()->scheduled()->make(['publish_date' => now()->subDay()->toDateString()]),
    };

    expect($post->isLive(LocalDateFormatter::now()))->toBe($live);
})->with([
    ['published', true],
    ['published-no-date', true],
    ['draft', false],
    ['scheduled-future', false],
    ['scheduled-past', true],
]);

test('a post lives under /{locale}/blog/{slug} and has no address in a missing locale', function (): void {
    config(['app.url' => 'https://example.test']);
    $post = Post::factory()->withTranslation('en', ['slug' => 'hello'])->create()->load('translations');

    expect($post->publicUrl('en'))->toBe('/en/blog/hello')
        ->and($post->absoluteUrl('en'))->toBe('https://example.test/en/blog/hello')
        ->and($post->publicUrl('az'))->toBeNull();
});

test('the automatic description comes from the excerpt, else from the body', function (): void {
    $withExcerpt = Post::factory()->withTranslation('en', ['excerpt' => 'Short <summary>', 'body' => '<p>Long body</p>'])->create();
    $withoutExcerpt = Post::factory()->withTranslation('en', ['excerpt' => null, 'body' => '<p>Long body</p>'])->create();
    $resolver = app(SeoMetaResolver::class);

    expect($resolver->resolve($withExcerpt->load('translations'), 'en')['description'])->toBe('Short <summary>')
        ->and($resolver->resolve($withoutExcerpt->load('translations'), 'en')['description'])->toBe('Long body');
});

test('the cover is the automatic sharing image and the type is article', function (): void {
    $cover = Media::factory()->public()->create(['mime_type' => 'image/png', 'size' => 1000]);
    $post = Post::factory()->withTranslation('en')->create();
    $post->attachSingle(MediaCollectionEnum::CoverCollection->value, $cover);

    $seo = app(SeoMetaResolver::class)->resolve($post->fresh()->load('translations'), 'en');

    expect($seo['og_type'])->toBe('article')
        ->and($seo['og_image']['url'])->toBe(app(MediaUrlService::class)->appPublicUrl($cover));
});

test('two posts cannot share a slug in one locale, but may in different locales', function (): void {
    Post::factory()->withTranslation('en', ['slug' => 'same'])->create();
    Post::factory()->withTranslation('az', ['slug' => 'same'])->create();

    expect(fn () => Post::factory()->withTranslation('en', ['slug' => 'same'])->create())
        ->toThrow(QueryException::class);
});

test('deleting a post removes its translations, meta and cover link', function (): void {
    $post = Post::factory()->withTranslation('en')->create();
    $post->attachSingle(MediaCollectionEnum::CoverCollection->value, Media::factory()->public()->create());
    SeoMeta::factory()->for($post, 'metable')->create(['locale' => 'en']);

    $post->delete();

    $this->assertDatabaseMissing('model_translations', ['translatable_type' => 'post', 'translatable_id' => $post->id]);
    $this->assertDatabaseMissing('seo_meta', ['metable_type' => 'post', 'metable_id' => $post->id]);
    $this->assertDatabaseMissing('mediables', ['mediable_type' => 'post', 'mediable_id' => $post->id]);
});

test('deleting a series keeps its posts outside any series', function (): void {
    $series = Series::factory()->withTitle('en')->create();
    $post = Post::factory()->create(['series_id' => $series->id, 'series_position' => 1]);

    $series->delete();

    expect($post->fresh()->series_id)->toBeNull();
    $this->assertDatabaseMissing('model_translations', ['translatable_type' => 'series', 'translatable_id' => $series->id]);
});
