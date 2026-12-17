<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Enums\TwitterCardEnum;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tests\Support\PageFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
    $this->page = PageFixtures::create([], ['locale' => 'en', 'title' => 'About', 'slug' => 'about', 'path' => 'about']);
});

/**
 * An update payload whose default locale carries this meta.
 *
 * @param  array<string, mixed>  $meta
 * @return array<string, mixed>
 */
function metaPayload(array $meta): array
{
    return PageFixtures::payload([], ['en' => ['meta' => $meta]]);
}

function formImage(array $attributes = []): Media
{
    return Media::factory()->public()->create(['mime_type' => 'image/png', 'size' => 1000, ...$attributes]);
}

test('saving custom meta stores it, with the image uuid turned into its id', function (): void {
    $image = formImage();

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload([
            'seo_title' => 'Custom',
            'og_image' => $image->uuid,
            'nofollow' => true,
        ]))
        ->assertSessionHasNoErrors();

    expect(SeoMeta::query()->sole())
        ->metable_type->toBe('page')
        ->metable_id->toBe($this->page->id)
        ->locale->toBe('en')
        ->seo_title->toBe('Custom')
        ->og_image_id->toBe($image->id)
        ->nofollow->toBeTrue();
});

test('saving only automatic values removes the stored row', function (): void {
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['seo_title' => 'Old']);

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['seo_title' => null, 'noindex' => false]))
        ->assertSessionHasNoErrors();

    expect(SeoMeta::query()->count())->toBe(0);
});

test('an image that cannot be shared is rejected', function (array $attributes, bool $trash, string $message): void {
    $image = formImage($attributes);

    if ($trash) {
        $image->delete();
    }

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['og_image' => $image->uuid, 'twitter_image' => $image->uuid]))
        ->assertSessionHasErrors([
            'translations.en.meta.og_image' => __("meta.validation.{$message}"),
            'translations.en.meta.twitter_image' => __("meta.validation.{$message}"),
        ]);
})->with([
    'private' => [['visibility' => 'private'], false, 'image_not_public'],
    'svg' => [['mime_type' => 'image/svg+xml'], false, 'image_type'],
    'not an image' => [['mime_type' => 'application/pdf'], false, 'image_type'],
    '5 MB or more' => [['size' => 5 * 1024 * 1024], false, 'image_too_large'],
    'trashed' => [[], true, 'image_missing'],
]);

test('an unknown image uuid is rejected', function (): void {
    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['og_image' => 'no-such-uuid']))
        ->assertSessionHasErrors(['translations.en.meta.og_image' => __('meta.validation.image_missing')]);
});

test('a canonical URL cannot be combined with noindex', function (): void {
    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['noindex' => true, 'canonical_url' => 'https://example.test/a']))
        ->assertSessionHasErrors(['translations.en.meta.canonical_url' => __('meta.validation.canonical_with_noindex')]);
});

test('a canonical URL must use https when the site runs on https', function (): void {
    config(['app.url' => 'https://tagler.test']);

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['canonical_url' => 'http://example.test/a']))
        ->assertSessionHasErrors('translations.en.meta.canonical_url');
});

test('a meta error names the field by its form label', function (): void {
    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['canonical_url' => 'ftp://example.test/a']))
        ->assertSessionHasErrors([
            'translations.en.meta.canonical_url' => __('validation.url', ['attribute' => __('meta.form.canonical_url')]),
        ]);
});

test('a canonical URL may use http when the site itself runs on http', function (): void {
    config(['app.url' => 'http://localhost:8100']);

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['canonical_url' => 'http://example.test/a']))
        ->assertSessionHasNoErrors();
});

test('the meta lengths are limited', function (string $field, int $max): void {
    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload([$field => str_repeat('a', $max + 1)]))
        ->assertSessionHasErrors("translations.en.meta.{$field}");
})->with([
    'seo_title' => ['seo_title', 255],
    'seo_description' => ['seo_description', 500],
    'og_title' => ['og_title', 255],
    'og_description' => ['og_description', 500],
    'og_image_alt' => ['og_image_alt', 420],
    'twitter_title' => ['twitter_title', 255],
    'twitter_description' => ['twitter_description', 500],
    'keywords' => ['keywords', 255],
]);

test('saving the X text, X card and keywords stores them', function (): void {
    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload([
            'twitter_title' => 'X title',
            'twitter_description' => 'X text',
            'twitter_card' => 'summary_large_image',
            'keywords' => 'lakes, maps',
        ]))
        ->assertSessionHasNoErrors();

    expect(SeoMeta::query()->sole())
        ->twitter_title->toBe('X title')
        ->twitter_description->toBe('X text')
        ->twitter_card->toBe(TwitterCardEnum::SummaryLargeImage)
        ->keywords->toBe('lakes, maps');
});

test('an unknown X card is rejected', function (): void {
    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['twitter_card' => 'player']))
        ->assertSessionHasErrors('translations.en.meta.twitter_card');
});

test('meta of a locale with no title and slug does not make the locale count as filled', function (): void {
    $payload = PageFixtures::payload([], ['az' => ['meta' => ['noindex' => false, 'nofollow' => false]]]);

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), $payload)
        ->assertSessionHasNoErrors();

    expect(SeoMeta::query()->count())->toBe(0);
});

test('removing a locale removes its meta', function (): void {
    PageFixtures::addTranslation($this->page, 'az', ['slug' => 'haqqinda', 'path' => 'haqqinda']);
    SeoMeta::factory()->forOwner($this->page, 'az')->create(['seo_title' => 'AZ']);

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), PageFixtures::payload())
        ->assertSessionHasNoErrors();

    expect(SeoMeta::query()->count())->toBe(0);
});

test('deleting the page deletes its meta and nothing else', function (): void {
    $other = PageFixtures::create([], ['locale' => 'en', 'slug' => 'other', 'path' => 'other']);
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['seo_title' => 'Gone']);
    SeoMeta::factory()->forOwner($other, 'en')->create(['seo_title' => 'Kept']);

    $this->actingAs($this->admin)->delete(route('pages.destroy', $this->page))->assertSessionHasNoErrors();

    expect(SeoMeta::query()->pluck('seo_title')->all())->toBe(['Kept']);
});

test('the edit form sends the saved meta and the automatic values', function (): void {
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['seo_title' => 'Saved']);

    $this->actingAs($this->admin)
        ->get(route('pages.edit', $this->page))
        ->assertInertia(fn (Assert $page) => $page
            ->where('model.translations.en.meta.seo_title', 'Saved')
            ->where('model.translations.en.meta.og_title', null)
            ->where('model.translations.az.meta.noindex', false)
            ->where('metaAutomatic.en.seo_title', 'About')
            ->where('metaAutomatic.en.canonical_url', rtrim(config('app.url'), '/').'/en/about'));
});

test('the edit form drops a saved image that can no longer be shared', function (): void {
    $image = formImage();
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['og_image_id' => $image->id]);
    $image->delete();

    $this->actingAs($this->admin)
        ->get(route('pages.edit', $this->page))
        ->assertInertia(fn (Assert $page) => $page->where('model.translations.en.meta.og_image', null));
});

test('an old revision that still holds SEO fields opens with the live meta', function (): void {
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['seo_title' => 'Live']);
    $revision = PageRevision::factory()->create([
        'page_id' => $this->page->id,
        'snapshot' => [
            'status' => 'published',
            'parent_id' => null,
            'translations' => ['en' => ['title' => 'Old', 'slug' => 'about', 'seo_title' => 'Old SEO', 'seo_description' => 'Old text']],
        ],
    ]);

    $this->actingAs($this->admin)
        ->get(route('pages.edit', ['page' => $this->page, 'revision' => $revision->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('model.translations.en.title', 'Old')
            ->missing('model.translations.en.seo_title')
            ->where('model.translations.en.meta.seo_title', 'Live'));
});

test('a new revision holds the meta of each locale, with image uuids', function (): void {
    $image = formImage();

    $this->actingAs($this->admin)
        ->put(route('pages.update', $this->page), metaPayload(['seo_title' => 'Custom', 'og_image' => $image->uuid, 'twitter_card' => 'summary']))
        ->assertSessionHasNoErrors();

    expect(PageRevision::query()->latest('id')->first()->snapshot['translations']['en']['meta'])
        ->seo_title->toBe('Custom')
        ->og_image->toBe($image->uuid)
        ->twitter_card->toBe('summary')
        ->og_title->toBeNull();
});

test('a revision with meta opens with its own meta', function (): void {
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['seo_title' => 'Live']);
    $revision = revisionWithMeta($this->page, ['seo_title' => 'Old SEO', 'keywords' => 'old']);

    $this->actingAs($this->admin)
        ->get(route('pages.edit', ['page' => $this->page, 'revision' => $revision->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('model.translations.en.meta.seo_title', 'Old SEO')
            ->where('model.translations.en.meta.keywords', 'old')
            ->where('model.translations.en.meta.twitter_title', null)
            ->where('model.translations.en.meta.noindex', false));
});

test('a revision with automatic meta resets the live custom meta to automatic', function (): void {
    SeoMeta::factory()->forOwner($this->page, 'en')->create(['seo_title' => 'Live']);
    $revision = revisionWithMeta($this->page, []);

    $this->actingAs($this->admin)
        ->get(route('pages.edit', ['page' => $this->page, 'revision' => $revision->id]))
        ->assertInertia(fn (Assert $page) => $page->where('model.translations.en.meta.seo_title', null));
});

test('a revision image that can no longer be shared opens as no image', function (): void {
    $kept = formImage();
    $trashed = formImage();
    $trashed->delete();
    $revision = revisionWithMeta($this->page, ['og_image' => $kept->uuid, 'twitter_image' => $trashed->uuid]);

    $this->actingAs($this->admin)
        ->get(route('pages.edit', ['page' => $this->page, 'revision' => $revision->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('model.translations.en.meta.og_image', $kept->uuid)
            ->where('model.translations.en.meta.twitter_image', null));
});

/**
 * A revision whose English translation holds this meta. Keys left out are automatic (null).
 *
 * @param  array<string, mixed>  $meta
 */
function revisionWithMeta(Page $page, array $meta): PageRevision
{
    return PageRevision::factory()->create([
        'page_id' => $page->id,
        'snapshot' => [
            'status' => 'published',
            'parent_id' => null,
            'translations' => ['en' => ['title' => 'Old', 'slug' => 'about', 'meta' => $meta]],
        ],
    ]);
}
