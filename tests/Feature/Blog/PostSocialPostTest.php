<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Support\ThemePackageReader;
use Tests\Support\ThemeFixtures;

const SOCIAL_VIDEO = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
    $this->locale = config('app.locale');
});

/**
 * A valid save payload with the given post fields.
 *
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function socialPostPayload(array $fields = []): array
{
    return [
        'status' => 'published',
        'publish_date' => '2026-01-10',
        'publish_time' => '09:00',
        'translations' => [config('app.locale') => ['title' => 'Hello', 'slug' => 'hello']],
        ...$fields,
    ];
}

test('each network has an icon file', function (SocialNetworkEnum $network): void {
    expect(public_path($network->icon()))->toBeFile();
})->with(SocialNetworkEnum::cases());

test('the address of one post gives its iframe address', function (SocialNetworkEnum $network, string $url, string $embedUrl): void {
    expect($network->embedUrl($url))->toBe($embedUrl);
})->with([
    [SocialNetworkEnum::YouTube, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    [SocialNetworkEnum::YouTube, 'https://youtu.be/dQw4w9WgXcQ?si=abc', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    [SocialNetworkEnum::YouTube, 'https://m.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    [SocialNetworkEnum::Vimeo, 'https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871'],
    [SocialNetworkEnum::Vimeo, 'https://vimeo.com/76979871/8272103f6e', 'https://player.vimeo.com/video/76979871?h=8272103f6e'],
    [SocialNetworkEnum::Instagram, 'https://www.instagram.com/p/CUbHfhpswxt/?img_index=1', 'https://www.instagram.com/p/CUbHfhpswxt/embed/'],
    [SocialNetworkEnum::Instagram, 'https://www.instagram.com/some.user/reel/CUbHfhpswxt/', 'https://www.instagram.com/p/CUbHfhpswxt/embed/'],
    [SocialNetworkEnum::Facebook, 'https://www.facebook.com/facebook/posts/10154009990506729/?mibextid=x', 'https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2Ffacebook%2Fposts%2F10154009990506729&show_text=true'],
    [SocialNetworkEnum::Facebook, 'https://m.facebook.com/permalink.php?story_fbid=12&id=34&x=1', 'https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2Fpermalink.php%3Fstory_fbid%3D12%26id%3D34&show_text=true'],
    [SocialNetworkEnum::Facebook, 'https://www.facebook.com/watch/?v=10153231379946729', 'https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Fwatch%3Fv%3D10153231379946729&show_text=true'],
    [SocialNetworkEnum::TikTok, 'https://www.tiktok.com/@scout2015/video/6718335390845095173', 'https://www.tiktok.com/embed/v2/6718335390845095173'],
    [SocialNetworkEnum::X, 'https://x.com/jack/status/20?s=20', 'https://platform.twitter.com/embed/Tweet.html?id=20'],
    [SocialNetworkEnum::X, 'https://twitter.com/jack/status/20', 'https://platform.twitter.com/embed/Tweet.html?id=20'],
    [SocialNetworkEnum::LinkedIn, 'https://www.linkedin.com/feed/update/urn:li:share:6898694772484112384/', 'https://www.linkedin.com/embed/feed/update/urn:li:share:6898694772484112384'],
    [SocialNetworkEnum::LinkedIn, 'https://www.linkedin.com/posts/some-one_topic-activity-6898694772484112384-AbCd', 'https://www.linkedin.com/embed/feed/update/urn:li:activity:6898694772484112384'],
    [SocialNetworkEnum::Telegram, 'https://t.me/durov/1', 'https://t.me/durov/1?embed=1'],
    [SocialNetworkEnum::Threads, 'https://www.threads.net/@zuck/post/CuXFPIeLLod', 'https://www.threads.com/@zuck/post/CuXFPIeLLod/embed'],
    [SocialNetworkEnum::Pinterest, 'https://uk.pinterest.com/pin/99360735500167749/', 'https://assets.pinterest.com/ext/embed.html?id=99360735500167749'],
    [SocialNetworkEnum::Pinterest, 'https://www.pinterest.co.uk/pin/some-title--99360735500167749/', 'https://assets.pinterest.com/ext/embed.html?id=99360735500167749'],
]);

test('an address of another site is refused', function (string $network, string $url): void {
    $this->actingAs($this->admin)
        ->post(route('posts.store'), socialPostPayload(['social_network' => $network, 'social_url' => $url]))
        ->assertSessionHasErrors(['social_url' => __('blog.errors.social_url_wrong_network', ['network' => SocialNetworkEnum::from($network)->label()])]);

    expect(Post::query()->count())->toBe(0);
})->with([
    'another network' => ['instagram', SOCIAL_VIDEO],
    'network domain as a subdomain' => ['youtube', 'https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ'],
    'network domain as an ending' => ['x', 'https://netflix.com/jack/status/20'],
    'network domain in the path' => ['youtube', 'https://evil.com/youtube.com/watch?v=dQw4w9WgXcQ'],
    'network domain as the user' => ['youtube', 'https://youtube.com@evil.com/watch?v=dQw4w9WgXcQ'],
]);

test('an address that is not one post is refused', function (string $network, string $url): void {
    $this->actingAs($this->admin)
        ->post(route('posts.store'), socialPostPayload(['social_network' => $network, 'social_url' => $url]))
        ->assertSessionHasErrors(['social_url' => __('blog.errors.social_url_not_a_post', ['network' => SocialNetworkEnum::from($network)->label()])]);
})->with([
    ['youtube', 'https://www.youtube.com/@channel'],
    ['vimeo', 'https://vimeo.com/staff'],
    ['instagram', 'https://www.instagram.com/some_profile/'],
    ['facebook', 'https://www.facebook.com/share/p/1AbCdEfGh/'],
    ['tiktok', 'https://vm.tiktok.com/ZMabc/'],
    ['x', 'https://x.com/jack'],
    ['linkedin', 'https://www.linkedin.com/in/someone/'],
    ['telegram', 'https://t.me/c/1234567/89'],
    ['threads', 'https://www.threads.net/@zuck'],
    ['pinterest', 'https://pin.it/abc123'],
]);

test('invalid pairs of network and address are refused', function (array $fields, string $errorField): void {
    $this->actingAs($this->admin)
        ->post(route('posts.store'), socialPostPayload($fields))
        ->assertSessionHasErrors($errorField);
})->with([
    'no address' => [['social_network' => 'youtube', 'social_url' => ''], 'social_url'],
    'no network' => [['social_network' => null, 'social_url' => SOCIAL_VIDEO], 'social_network'],
    'unknown network' => [['social_network' => 'myspace', 'social_url' => SOCIAL_VIDEO], 'social_network'],
    'script address' => [['social_network' => 'youtube', 'social_url' => 'javascript:alert(1)//youtube.com'], 'social_url'],
]);

test('the linked post is saved, kept in the revision, sent to the form, and removed', function (): void {
    $this->actingAs($this->admin)
        ->post(route('posts.store'), socialPostPayload(['social_network' => 'youtube', 'social_url' => SOCIAL_VIDEO]))
        ->assertSessionHasNoErrors();

    $post = Post::query()->firstOrFail();
    $revision = PostRevision::query()->where('post_id', $post->id)->firstOrFail();

    expect($post->social_network)->toBe(SocialNetworkEnum::YouTube)
        ->and($revision->snapshot)->toMatchArray(['social_network' => 'youtube', 'social_url' => SOCIAL_VIDEO]);

    $this->put(route('posts.update', $post), socialPostPayload())->assertSessionHasNoErrors();

    expect($post->fresh()->social_url)->toBe(SOCIAL_VIDEO);

    $this->put(route('posts.update', $post), socialPostPayload(['social_network' => null, 'social_url' => '']))->assertSessionHasNoErrors();

    expect($post->fresh())->social_network->toBeNull()->social_url->toBeNull();

    $this->get(route('posts.edit', [$post, 'revision' => $revision->id]))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->has('socialNetworks', count(SocialNetworkEnum::cases()))
            ->where('model.social_network', 'youtube')
            ->where('model.social_url', SOCIAL_VIDEO));
});

test('the theme gets the linked post, or null', function (): void {
    ThemeFixtures::activateProbe();
    $post = Post::factory()->withTranslation($this->locale, ['title' => 'Hello', 'slug' => 'hello'])->create();

    expect(ThemeFixtures::context($this->get("/{$this->locale}/blog/hello"))['post']['social_post'])->toBeNull();

    $post->update(['social_network' => SocialNetworkEnum::YouTube, 'social_url' => SOCIAL_VIDEO]);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/blog/hello"))['post']['social_post'])->toBe([
        'network' => 'youtube',
        'label' => 'YouTube',
        'icon' => '/modules/blog/icons/social/youtube.svg',
        'url' => SOCIAL_VIDEO,
        'embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
    ]);
});

test('the default theme embeds the linked post in an iframe', function (): void {
    $themes = app(ThemeServiceContract::class);
    $themes->activate($themes->install(app(ThemePackageReader::class)->read(config('modules.theme.path').'/default'))->slug);
    $post = Post::factory()->withTranslation($this->locale, ['title' => 'Hello', 'slug' => 'hello'])->create();

    $this->get("/{$this->locale}/blog/hello")->assertOk()->assertDontSee('<iframe', false);

    $post->update(['social_network' => SocialNetworkEnum::YouTube, 'social_url' => SOCIAL_VIDEO]);

    $this->get("/{$this->locale}/blog/hello")->assertOk()->assertSee('<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"', false);
});
