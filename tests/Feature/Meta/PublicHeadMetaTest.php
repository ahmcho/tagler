<?php

use App\Modules\Media\Models\Media;
use App\Modules\Meta\Models\SeoMeta;
use App\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tests\Support\PageFixtures;

test('the server head has the robots, image and X tags of the page', function (): void {
    $page = PageFixtures::create([], ['locale' => 'en', 'title' => 'Gallery', 'slug' => 'gallery', 'path' => 'gallery']);
    $image = Media::factory()->public()->create(['mime_type' => 'image/jpeg', 'size' => 1000, 'metadata' => ['width' => 1200, 'height' => 630]]);
    SeoMeta::factory()->forOwner($page, 'en')->create(['og_image_id' => $image->id, 'og_image_alt' => 'Our work', 'noindex' => true, 'nofollow' => true]);
    app(SettingServiceContract::class)->setMany(['app_name' => 'Tagler', 'twitter_site' => '@tagler']);
    $imageUrl = rtrim(config('app.url'), '/').route('media.public', ['file' => $image->uuid], false);

    $html = $this->get('/en/gallery')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="noindex, nofollow" data-inertia="robots">')
        ->toContain('<meta property="og:site_name" content="Tagler" data-inertia="og:site_name">')
        ->toContain('<meta property="og:image" content="'.$imageUrl.'" data-inertia="og:image">')
        ->toContain('<meta property="og:image:alt" content="Our work" data-inertia="og:image:alt">')
        ->toContain('<meta property="og:image:width" content="1200" data-inertia="og:image:width">')
        ->toContain('<meta property="og:image:height" content="630" data-inertia="og:image:height">')
        ->toContain('<meta name="twitter:card" content="summary_large_image" data-inertia="twitter:card">')
        ->toContain('<meta name="twitter:image" content="'.$imageUrl.'" data-inertia="twitter:image">')
        ->toContain('<meta name="twitter:site" content="@tagler" data-inertia="twitter:site">');
});

test('a page with only automatic values has only the image preview robots tag and no image or X site tags', function (): void {
    PageFixtures::create([], ['locale' => 'en', 'title' => 'Plain', 'slug' => 'plain', 'path' => 'plain']);

    $html = $this->get('/en/plain')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="twitter:card" content="summary" data-inertia="twitter:card">')
        ->toContain('<meta name="robots" content="max-image-preview:large" data-inertia="robots">')
        ->not->toContain('og:image')
        ->not->toContain('twitter:site');
});

test('the not-found page has the same props shape with an empty meta', function (): void {
    $this->get('/en/missing')->assertNotFound()->assertInertia(fn ($page) => $page
        ->where('page.seo.title', __('pages.public.not_found_title'))
        ->where('page.seo.og_image', null)
        ->where('page.canonical_url', null));
});

test('verification tags are in the server head without an Inertia key', function (): void {
    app(SettingServiceContract::class)->setMany(['bing_site_verification' => 'ABC123', 'title_separator' => '|', 'app_name' => 'Tagler']);
    PageFixtures::create([], ['locale' => 'en', 'title' => 'Plain', 'slug' => 'plain', 'path' => 'plain']);

    expect($this->get('/en/plain')->assertOk()->getContent())
        ->toContain('<meta name="msvalidate.01" content="ABC123">')
        ->not->toContain('google-site-verification')
        ->toContain('<title data-inertia="">Plain | Tagler</title>');
});

test('the server head has each keywords and X text tag once', function (): void {
    $page = PageFixtures::create([], ['locale' => 'en', 'title' => 'Maps', 'slug' => 'maps', 'path' => 'maps']);
    SeoMeta::factory()->forOwner($page, 'en')->create(['keywords' => 'lakes, maps', 'twitter_title' => 'X title', 'twitter_description' => 'X text']);

    $html = $this->get('/en/maps')->assertOk()->getContent();

    expect(substr_count($html, '<meta name="keywords" content="lakes, maps" data-inertia="keywords">'))->toBe(1)
        ->and(substr_count($html, '<meta name="twitter:title" content="X title" data-inertia="twitter:title">'))->toBe(1)
        ->and(substr_count($html, '<meta name="twitter:description" content="X text" data-inertia="twitter:description">'))->toBe(1);
});

test('a page with no keywords and no description has no keywords or X description tag', function (): void {
    PageFixtures::create([], ['locale' => 'en', 'title' => 'Plain', 'slug' => 'plain', 'path' => 'plain', 'body' => null]);

    expect($this->get('/en/plain')->assertOk()->getContent())
        ->toContain('<meta name="twitter:title" content="Plain" data-inertia="twitter:title">')
        ->not->toContain('name="keywords"')
        ->not->toContain('twitter:description');
});
