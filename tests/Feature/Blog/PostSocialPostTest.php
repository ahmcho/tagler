<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;
use Tagler\Modules\Blog\Enums\SocialPostFormatEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Support\ThemePackageReader;
use Tests\Support\ThemeFixtures;

const SOCIAL_VIDEO = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

const SOCIAL_TWEET = 'https://x.com/jack/status/20';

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
        ->post(route('posts.store'), socialPostPayload(['social_posts' => [['network' => $network, 'url' => $url]]]))
        ->assertSessionHasErrors(['social_posts.0.url' => __('blog.errors.social_url_wrong_network', ['network' => SocialNetworkEnum::from($network)->label()])]);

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
        ->post(route('posts.store'), socialPostPayload(['social_posts' => [['network' => $network, 'url' => $url]]]))
        ->assertSessionHasErrors(['social_posts.0.url' => __('blog.errors.social_url_not_a_post', ['network' => SocialNetworkEnum::from($network)->label()])]);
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

test('an invalid list is refused, with the error on the item that is wrong', function (mixed $socialPosts, string $errorField): void {
    $this->actingAs($this->admin)
        ->post(route('posts.store'), socialPostPayload(['social_posts' => $socialPosts]))
        ->assertSessionHasErrors($errorField);

    expect(Post::query()->count())->toBe(0);
})->with([
    'no address' => [[['network' => 'youtube', 'url' => '']], 'social_posts.0.url'],
    'no network' => [[['network' => null, 'url' => SOCIAL_VIDEO]], 'social_posts.0.network'],
    'unknown network' => [[['network' => 'myspace', 'url' => SOCIAL_VIDEO]], 'social_posts.0.network'],
    'network is a list' => [[['network' => ['x'], 'url' => SOCIAL_VIDEO]], 'social_posts.0.network'],
    'script address' => [[['network' => 'youtube', 'url' => 'javascript:alert(1)//youtube.com']], 'social_posts.0.url'],
    'second item' => [[['network' => 'youtube', 'url' => SOCIAL_VIDEO], ['network' => 'x', 'url' => SOCIAL_VIDEO]], 'social_posts.1.url'],
    'item is a string' => [[SOCIAL_VIDEO], 'social_posts.0'],
    'not a list' => [SOCIAL_VIDEO, 'social_posts'],
    'same address twice' => [[['network' => 'youtube', 'url' => SOCIAL_VIDEO], ['network' => 'youtube', 'url' => SOCIAL_VIDEO]], 'social_posts.1.url'],
    'same post with another address' => [[['network' => 'youtube', 'url' => SOCIAL_VIDEO], ['network' => 'youtube', 'url' => 'https://youtu.be/dQw4w9WgXcQ']], 'social_posts.1.url'],
]);

test('a post has no more linked posts than the maximum', function (): void {
    $socialPosts = array_map(fn (int $id): array => ['network' => 'x', 'url' => "https://x.com/jack/status/{$id}"], range(1, config('modules.blog.social_posts_max') + 1));

    $this->actingAs($this->admin)
        ->post(route('posts.store'), socialPostPayload(['social_posts' => $socialPosts]))
        ->assertSessionHasErrors('social_posts');

    $this->post(route('posts.store'), socialPostPayload(['social_posts' => array_slice($socialPosts, 1)]))->assertSessionHasNoErrors();

    expect(Post::query()->firstOrFail()->social_posts)->toBe(array_slice($socialPosts, 1));
});

test('the linked posts are saved in order, reordered, kept in the revision, sent to the form, and removed', function (): void {
    $video = ['network' => 'youtube', 'url' => SOCIAL_VIDEO];
    $tweet = ['network' => 'x', 'url' => SOCIAL_TWEET];

    $this->actingAs($this->admin)
        ->post(route('posts.store'), socialPostPayload(['social_posts' => [$video, $tweet]]))
        ->assertSessionHasNoErrors();

    $post = Post::query()->firstOrFail();
    $revision = PostRevision::query()->where('post_id', $post->id)->firstOrFail();

    expect($post->social_posts)->toBe([$video, $tweet])
        ->and($revision->snapshot['social_posts'])->toEqual([$video, $tweet]);

    $this->put(route('posts.update', $post), socialPostPayload(['social_posts' => [$tweet, $video]]))->assertSessionHasNoErrors();
    expect($post->fresh()->social_posts)->toBe([$tweet, $video]);

    $this->put(route('posts.update', $post), socialPostPayload())->assertSessionHasNoErrors();
    expect($post->fresh()->social_posts)->toBe([$tweet, $video]);

    $this->put(route('posts.update', $post), socialPostPayload(['social_posts' => []]))->assertSessionHasNoErrors();
    expect($post->fresh()->social_posts)->toBe([]);

    $this->get(route('posts.edit', [$post, 'revision' => $revision->id]))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->has('socialNetworks', count(SocialNetworkEnum::cases()))
            ->where('socialPostsMax', config('modules.blog.social_posts_max'))
            ->has('model.social_posts', 2)
            ->where('model.social_posts.0.url', SOCIAL_VIDEO)
            ->where('model.social_posts.1.url', SOCIAL_TWEET));
});

test('a revision from before the list opens with its one linked post', function (array $oldFields, array $socialPosts): void {
    $post = Post::factory()->create(['social_posts' => [['network' => 'x', 'url' => SOCIAL_TWEET]]]);
    $revision = PostRevision::factory()->for($post)->create();
    $revision->update(['snapshot' => [...$revision->snapshot, ...$oldFields]]);

    $this->actingAs($this->admin)
        ->get(route('posts.edit', [$post, 'revision' => $revision->id]))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('model.social_posts', $socialPosts));
})->with([
    'with a linked post' => [['social_network' => 'youtube', 'social_url' => SOCIAL_VIDEO], [['network' => 'youtube', 'url' => SOCIAL_VIDEO]]],
    'without a linked post' => [['social_network' => null, 'social_url' => null], []],
]);

test('the migration moves the linked post to the list and back', function (): void {
    $migration = require base_path('src/Modules/Blog/Database/Migrations/2026_12_28_152953_replace_social_post_with_social_posts_on_posts_table.php');
    $linked = Post::factory()->create(['social_posts' => [['network' => 'youtube', 'url' => SOCIAL_VIDEO], ['network' => 'x', 'url' => SOCIAL_TWEET]]]);
    $empty = Post::factory()->create(['social_posts' => []]);

    $migration->down();

    expect(DB::table('posts')->find($linked->id))->social_network->toBe('youtube')->social_url->toBe(SOCIAL_VIDEO)
        ->and(DB::table('posts')->find($empty->id))->social_network->toBeNull()->social_url->toBeNull();

    $migration->up();

    expect($linked->fresh()->social_posts)->toBe([['network' => 'youtube', 'url' => SOCIAL_VIDEO]])
        ->and($empty->fresh()->social_posts)->toBeNull();
});

test('the theme gets the linked posts in order, without one that cannot be embedded', function (): void {
    ThemeFixtures::activateProbe();
    $post = Post::factory()->withTranslation($this->locale, ['title' => 'Hello', 'slug' => 'hello'])->create();

    expect(ThemeFixtures::context($this->get("/{$this->locale}/blog/hello"))['post'])
        ->social_posts->toBe([])
        ->social_post->toBeNull();

    $post->update(['social_posts' => [
        ['network' => 'myspace', 'url' => 'https://myspace.com/1'],
        ['network' => 'youtube', 'url' => SOCIAL_VIDEO],
        ['network' => 'x', 'url' => 'https://x.com/jack'],
        ['network' => 'x', 'url' => SOCIAL_TWEET],
    ]]);

    $video = [
        'network' => 'youtube',
        'label' => 'YouTube',
        'icon' => '/modules/blog/icons/social/youtube.svg',
        'url' => SOCIAL_VIDEO,
        'embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
        'format' => 'landscape',
    ];

    $context = ThemeFixtures::context($this->get("/{$this->locale}/blog/hello"))['post'];

    expect($context['social_post'])->toBe($video)
        ->and($context['social_posts'])->toHaveCount(2)
        ->and($context['social_posts'][0])->toBe($video)
        ->and($context['social_posts'][1]['url'])->toBe(SOCIAL_TWEET);
});

test('the default theme shows each linked post in order, and loads no iframe before a click', function (): void {
    $themes = app(ThemeServiceContract::class);
    $themes->activate($themes->install(app(ThemePackageReader::class)->read(config('modules.theme.path').'/default'))->slug);
    $post = Post::factory()->withTranslation($this->locale, ['title' => 'Hello', 'slug' => 'hello'])->create();

    $this->get("/{$this->locale}/blog/hello")->assertOk()
        ->assertDontSee('data-social-post', false)
        ->assertDontSee('js/social-post.js', false);

    $post->update(['social_posts' => [
        ['network' => 'x', 'url' => SOCIAL_TWEET],
        ['network' => 'youtube', 'url' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ'],
    ]]);

    $this->get("/{$this->locale}/blog/hello")->assertOk()
        ->assertSeeInOrder([
            'theme-default__social--x theme-default__social--card',
            'data-embed-url="https://platform.twitter.com/embed/Tweet.html?id=20"',
            '<a href="'.SOCIAL_TWEET.'" target="_blank" rel="noopener noreferrer">',
            __('theme.default.social_view_on', ['network' => 'X']),
            'theme-default__social--youtube theme-default__social--portrait',
            'data-embed-url="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"',
            'js/social-post.js',
        ], false)
        ->assertDontSee('<iframe', false)
        ->assertDontSee(' src="https://', false);
});

test('the address gives the format of the post', function (SocialNetworkEnum $network, string $url, SocialPostFormatEnum $format): void {
    expect($network->embedUrl($url))->not->toBeNull()
        ->and($network->format($url))->toBe($format);
})->with([
    [SocialNetworkEnum::YouTube, SOCIAL_VIDEO, SocialPostFormatEnum::Landscape],
    [SocialNetworkEnum::YouTube, 'https://m.youtube.com/shorts/dQw4w9WgXcQ', SocialPostFormatEnum::Portrait],
    [SocialNetworkEnum::Vimeo, 'https://vimeo.com/76979871', SocialPostFormatEnum::Landscape],
    [SocialNetworkEnum::TikTok, 'https://www.tiktok.com/@scout2015/video/6718335390845095173', SocialPostFormatEnum::Portrait],
    [SocialNetworkEnum::Instagram, 'https://www.instagram.com/some.user/reel/CUbHfhpswxt/', SocialPostFormatEnum::Portrait],
    [SocialNetworkEnum::Instagram, 'https://www.instagram.com/p/CUbHfhpswxt/', SocialPostFormatEnum::Card],
    [SocialNetworkEnum::Facebook, 'https://www.facebook.com/reel/1166893887526553', SocialPostFormatEnum::Portrait],
    [SocialNetworkEnum::X, SOCIAL_TWEET, SocialPostFormatEnum::Card],
]);

test('the form gets the host pattern of each network', function (): void {
    $this->actingAs($this->admin)
        ->get(route('posts.create'))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('socialNetworks', fn ($networks): bool => collect($networks)
                ->filter(fn (array $network): bool => preg_match('/'.$network['hostPattern'].'/', 'm.youtube.com') === 1)
                ->pluck('value')->all() === ['youtube']));
});

test('the preview gives the iframe address, or null for an address that is not one post', function (string $url, ?string $embedUrl, ?string $format): void {
    $this->actingAs($this->admin)
        ->getJson(route('posts.social-preview', ['network' => 'youtube', 'url' => $url]))
        ->assertOk()
        ->assertExactJson(['embed_url' => $embedUrl, 'format' => $format]);
})->with([
    'a Short' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'portrait'],
    'a channel' => ['https://www.youtube.com/@channel', null, null],
    'another site' => ['https://evil.com/watch?v=dQw4w9WgXcQ', null, null],
    'incomplete' => ['https://', null, null],
    'script address' => ['javascript:alert(1)//youtube.com', null, null],
]);

test('the preview refuses an unknown network', function (): void {
    $this->actingAs($this->admin)
        ->getJson(route('posts.social-preview', ['network' => 'myspace', 'url' => SOCIAL_VIDEO]))
        ->assertUnprocessable();
});

test('the preview needs the permission to create or edit posts', function (array $permissions, int $status): void {
    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    $this->actingAs($user)
        ->getJson(route('posts.social-preview', ['network' => 'youtube', 'url' => SOCIAL_VIDEO]))
        ->assertStatus($status);
})->with([
    'list only' => [['blog.index'], HttpResponse::HTTP_FORBIDDEN],
    'create' => [['blog.store'], HttpResponse::HTTP_OK],
    'edit' => [['blog.update'], HttpResponse::HTTP_OK],
]);
