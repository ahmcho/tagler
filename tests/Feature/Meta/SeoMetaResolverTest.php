<?php

use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tests\Support\PageFixtures;

/**
 * @return array<string, mixed>
 */
function resolvedMeta(array $translation = [], array $stored = []): array
{
    $page = PageFixtures::create([], ['locale' => 'en', 'title' => 'About us', 'body' => '<p>We build things.</p>', ...$translation]);

    if ($stored !== []) {
        SeoMeta::factory()->forOwner($page, 'en')->create($stored);
    }

    return app(SeoMetaResolver::class)->resolve($page->fresh(['translations', 'seoMeta']), 'en');
}

function sharedImage(array $attributes = []): Media
{
    return Media::factory()->public()->create(['mime_type' => 'image/jpeg', 'size' => 1000, 'alt_text' => null, ...$attributes]);
}

test('plain text follows the shared cases', function (string $html, ?string $expected): void {
    expect(app(SeoMetaResolver::class)->plainText($html))->toBe($expected);
})->with(function (): array {
    $fixture = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/meta-plain-text.json'), true);

    return collect($fixture['cases'])->mapWithKeys(fn (array $case): array => [$case['name'] => [$case['html'], $case['expected']]])->all();
});

test('every value is automatic when nothing is stored', function (): void {
    $meta = resolvedMeta();

    expect($meta)
        ->title->toBe('About us')
        ->description->toBe('We build things.')
        ->og_title->toBe('About us')
        ->og_description->toBe('We build things.')
        ->og_image->toBeNull()
        ->twitter_card->toBe('summary')
        ->twitter_title->toBe('About us')
        ->twitter_description->toBe('We build things.')
        ->keywords->toBeNull()
        ->twitter_image->toBeNull()
        ->robots->toBe('max-image-preview:large')
        ->og_type->toBe('website');
});

test('a page with no body has no description', function (): void {
    expect(resolvedMeta(['body' => null]))
        ->description->toBeNull()
        ->og_description->toBeNull();
});

test('stored values win over the automatic values', function (): void {
    expect(resolvedMeta([], [
        'seo_title' => 'Custom title',
        'seo_description' => 'Custom description',
        'canonical_url' => 'https://example.test/elsewhere',
    ]))
        ->title->toBe('Custom title')
        ->description->toBe('Custom description')
        ->og_title->toBe('Custom title')
        ->og_description->toBe('Custom description')
        ->canonical_url->toBe('https://example.test/elsewhere');
});

test('the Open Graph text falls back to the resolved SEO text, not to the content', function (): void {
    expect(resolvedMeta([], ['og_title' => 'Shared title', 'seo_description' => 'Search text']))
        ->og_title->toBe('Shared title')
        ->og_description->toBe('Search text');
});

test('the canonical URL is the translation address when no override is stored', function (): void {
    $page = PageFixtures::create([], ['locale' => 'en', 'slug' => 'team', 'path' => 'team']);

    expect(app(SeoMetaResolver::class)->resolve($page, 'en')['canonical_url'])
        ->toBe(rtrim(config('app.url'), '/').'/en/team');
});

test('robots lists each directive that is on, and the image preview only when the page is indexed', function (array $flags, string $expected): void {
    expect(resolvedMeta([], $flags)['robots'])->toBe($expected);
})->with([
    'noindex' => [['noindex' => true], 'noindex'],
    'nofollow' => [['nofollow' => true], 'nofollow, max-image-preview:large'],
    'both' => [['noindex' => true, 'nofollow' => true], 'noindex, nofollow'],
]);

test('the image preview size comes from the settings', function (): void {
    app(SettingServiceContract::class)->setMany(['max_image_preview' => 'standard']);

    expect(resolvedMeta()['robots'])->toBe('max-image-preview:standard');
});

test('the separator adds the site name to the automatic search title only', function (): void {
    app(SettingServiceContract::class)->setMany(['title_separator' => '|', 'app_name' => 'Tagler']);

    expect(resolvedMeta())
        ->title->toBe('About us | Tagler')
        ->og_title->toBe('About us')
        ->and(resolvedMeta([], ['seo_title' => 'Custom']))
        ->title->toBe('Custom')
        ->og_title->toBe('Custom');
});

test('the homepage title and an empty separator get no suffix', function (): void {
    app(SettingServiceContract::class)->setMany(['title_separator' => '|', 'app_name' => 'Tagler']);
    $home = PageFixtures::create(['is_homepage' => true], ['locale' => 'en', 'title' => 'Home']);

    expect(app(SeoMetaResolver::class)->resolve($home, 'en')['title'])->toBe('Home');

    app(SettingServiceContract::class)->setMany(['title_separator' => '']);

    expect(resolvedMeta()['title'])->toBe('About us');
});

test('the form gets the suffix of the page', function (): void {
    app(SettingServiceContract::class)->setMany(['title_separator' => '–', 'app_name' => 'Tagler']);
    $page = PageFixtures::create([], ['locale' => 'en', 'title' => 'About us']);

    expect(app(SeoMetaResolver::class)->automatic($page, 'en'))
        ->title_suffix->toBe(' – Tagler')
        ->seo_title->toBe('About us – Tagler')
        ->og_title->toBe('About us');
});

test('verification codes are listed by meta name, only when filled', function (): void {
    app(SettingServiceContract::class)->setMany(['google_site_verification' => 'g-code', 'yandex_verification' => 'y123']);

    expect(resolvedMeta()['verification'])->toBe(['google-site-verification' => 'g-code', 'yandex-verification' => 'y123']);
});

test('the Open Graph image is the stored image, with its size and alt text', function (): void {
    $image = sharedImage(['alt_text' => 'A lake', 'metadata' => ['width' => 1200, 'height' => 630]]);

    $meta = resolvedMeta([], ['og_image_id' => $image->id]);

    expect($meta['og_image'])->toBe([
        'url' => rtrim(config('app.url'), '/').route('media.public', ['file' => $image->uuid], false),
        'alt' => 'A lake',
        'width' => 1200,
        'height' => 630,
    ])
        ->and($meta['twitter_card'])->toBe('summary_large_image')
        ->and($meta['twitter_image'])->toBe($meta['og_image']['url']);
});

test('the image alt text is the stored alt, then the media alt, then the Open Graph title', function (): void {
    $withAlt = sharedImage(['alt_text' => 'Media alt']);
    $withoutAlt = sharedImage();

    expect(resolvedMeta([], ['og_image_id' => $withAlt->id, 'og_image_alt' => 'Stored alt'])['og_image']['alt'])->toBe('Stored alt')
        ->and(resolvedMeta([], ['og_image_id' => $withAlt->id])['og_image']['alt'])->toBe('Media alt')
        ->and(resolvedMeta([], ['og_image_id' => $withoutAlt->id, 'og_title' => 'Shared'])['og_image']['alt'])->toBe('Shared');
});

test('the default image from the settings is used when no image is stored', function (): void {
    $default = sharedImage();
    app(SettingServiceContract::class)->setMany(['default_og_image' => $default->uuid]);

    expect(resolvedMeta()['og_image']['url'])->toContain($default->uuid);
});

test('an image that cannot be shared falls back to the default image', function (array $attributes, bool $trash): void {
    $default = sharedImage();
    app(SettingServiceContract::class)->setMany(['default_og_image' => $default->uuid]);
    $stored = sharedImage($attributes);

    if ($trash) {
        $stored->delete();
    }

    expect(resolvedMeta([], ['og_image_id' => $stored->id])['og_image']['url'])->toContain($default->uuid);
})->with([
    'trashed' => [[], true],
    'private' => [['visibility' => 'private'], false],
    'svg' => [['mime_type' => 'image/svg+xml'], false],
]);

test('a default image that cannot be shared gives no image', function (): void {
    $default = sharedImage(['visibility' => 'private']);
    app(SettingServiceContract::class)->setMany(['default_og_image' => $default->uuid]);

    expect(resolvedMeta())
        ->og_image->toBeNull()
        ->twitter_card->toBe('summary');
});

test('the X image is the stored X image, else the Open Graph image', function (): void {
    $og = sharedImage();
    $x = sharedImage();

    expect(resolvedMeta([], ['og_image_id' => $og->id, 'twitter_image_id' => $x->id])['twitter_image'])->toContain($x->uuid)
        ->and(resolvedMeta([], ['og_image_id' => $og->id])['twitter_image'])->toContain($og->uuid);
});

test('the site name and the X handle come from the settings, with one leading @', function (string $handle, ?string $expected): void {
    app(SettingServiceContract::class)->setMany(['app_name' => 'Tagler', 'twitter_site' => $handle]);

    expect(resolvedMeta())
        ->site_name->toBe('Tagler')
        ->twitter_site->toBe($expected);
})->with([
    'with @' => ['@tagler', '@tagler'],
    'without @' => ['tagler', '@tagler'],
    'empty' => ['', null],
]);

test('the X text falls back to the resolved Open Graph text', function (): void {
    expect(resolvedMeta([], ['og_title' => 'Shared title', 'og_description' => 'Shared text']))
        ->twitter_title->toBe('Shared title')
        ->twitter_description->toBe('Shared text')
        ->and(resolvedMeta([], ['seo_title' => 'Search title']))
        ->twitter_title->toBe('Search title');
});

test('the automatic X card is large only when there is an image', function (): void {
    expect(resolvedMeta([], ['og_image_id' => sharedImage()->id]))->twitter_card->toBe('summary_large_image')
        ->and(resolvedMeta())->twitter_card->toBe('summary');
});

test('stored X text, X card and keywords win over the automatic values', function (): void {
    expect(resolvedMeta([], [
        'og_image_id' => sharedImage()->id,
        'twitter_title' => 'X title',
        'twitter_description' => 'X text',
        'twitter_card' => 'summary',
        'keywords' => 'lakes, maps',
    ]))
        ->twitter_title->toBe('X title')
        ->twitter_description->toBe('X text')
        ->twitter_card->toBe('summary')
        ->keywords->toBe('lakes, maps');
});

test('the fallback head has the X text and no keywords', function (): void {
    expect(app(SeoMetaResolver::class)->fallback('Missing'))
        ->twitter_title->toBe('Missing')
        ->twitter_description->toBeNull()
        ->keywords->toBeNull();
});
