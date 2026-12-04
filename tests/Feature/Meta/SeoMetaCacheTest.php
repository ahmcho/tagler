<?php

use App\Modules\Media\Models\Media;
use App\Modules\Meta\Models\SeoMeta;
use App\Modules\Settings\Services\Contracts\SettingServiceContract;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PageFixtures;

beforeEach(function (): void {
    $this->page = PageFixtures::create([], ['locale' => 'en', 'title' => 'News', 'slug' => 'news', 'path' => 'news']);
    $this->image = Media::factory()->public()->create(['mime_type' => 'image/png', 'size' => 1000, 'alt_text' => 'Old alt']);
});

/**
 * Requests the page, so its props are cached, and returns the resolved meta.
 *
 * @return array<string, mixed>
 */
function cachedSeo(): array
{
    $seo = [];

    test()->get('/en/news')->assertInertia(function (Assert $page) use (&$seo): void {
        $seo = $page->toArray()['props']['page']['seo'];
    });

    return $seo;
}

test('saving and deleting meta clears the cached page', function (): void {
    expect(cachedSeo()['title'])->toBe('News');

    $meta = SeoMeta::factory()->forOwner($this->page, 'en')->create(['seo_title' => 'Fresh']);
    expect(cachedSeo()['title'])->toBe('Fresh');

    $meta->delete();
    expect(cachedSeo()['title'])->toBe('News');
});

test('a change to a used image clears the cached page', function (): void {
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['og_image_id' => $this->image->id]);
    expect(cachedSeo()['og_image']['alt'])->toBe('Old alt');

    $this->image->update(['alt_text' => 'New alt']);
    expect(cachedSeo()['og_image']['alt'])->toBe('New alt');

    $this->image->forceFill(['metadata' => ['width' => 1200, 'height' => 630]])->save();
    expect(cachedSeo()['og_image']['width'])->toBe(1200);

    $this->image->update(['visibility' => 'private']);
    expect(cachedSeo()['og_image'])->toBeNull();

    $this->image->update(['visibility' => 'public']);
    expect(cachedSeo()['og_image'])->not->toBeNull();

    $this->image->delete();
    expect(cachedSeo()['og_image'])->toBeNull();

    $this->image->restore();
    expect(cachedSeo()['og_image'])->not->toBeNull();

    $this->image->forceDelete();
    expect(cachedSeo()['og_image'])->toBeNull();
});

test('a change to the site settings clears every cached page', function (): void {
    expect(cachedSeo()['og_image'])->toBeNull();

    app(SettingServiceContract::class)->setMany(['default_og_image' => $this->image->uuid, 'twitter_site' => 'tagler', 'app_name' => 'Renamed']);

    expect(cachedSeo())
        ->og_image->not->toBeNull()
        ->twitter_site->toBe('@tagler')
        ->site_name->toBe('Renamed');
});

test('a change to the default image clears every cached page', function (): void {
    app(SettingServiceContract::class)->setMany(['default_og_image' => $this->image->uuid]);
    expect(cachedSeo()['og_image']['alt'])->toBe('Old alt');

    $this->image->update(['alt_text' => 'New alt']);

    expect(cachedSeo()['og_image']['alt'])->toBe('New alt');
});
