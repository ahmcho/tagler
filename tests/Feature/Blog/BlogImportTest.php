<?php

use App\Models\User;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Enums\BlogImportStepEnum;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Events\BlogImportProgressed;
use Tagler\Modules\Blog\Jobs\RunBlogImport;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Blog\Services\Contracts\BlogImportServiceContract;
use Tagler\Modules\Blog\Support\Import\SocialEmbeds;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;
use Tests\Support\OldBlogFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');

    $this->folder = sys_get_temp_dir().'/blog-import-'.uniqid();
    File::ensureDirectoryExists($this->folder);
    config([
        'modules.blog.import.sqlite_path' => $this->folder,
        'modules.blog.import.temporary_path' => $this->folder.'/runs',
        'modules.blog.import.cache_store' => 'array',
        'queue.connections.blog-import.driver' => 'sync',
    ]);

    Storage::fake('public');
    Storage::fake('local');
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response('', 404)]);
});

afterEach(fn () => File::deleteDirectory($this->folder));

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function importInput(string $source, array $changes = []): array
{
    return [
        'source' => $source,
        'driver' => 'sqlite',
        'database' => $source.'.sqlite',
        'prefix' => $source === 'wordpress' ? 'wp_' : '',
        'site_url' => 'https://old.example',
        'confirmed' => true,
        ...$changes,
    ];
}

/**
 * Runs an import or an analysis and returns the final state.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function runImport(string $source, string $route = 'posts.import.start', array $changes = []): array
{
    test()->actingAs(test()->admin)->postJson(route($route), importInput($source, $changes))->assertAccepted();

    return test()->getJson(route('posts.import.state'))->json('run');
}

function importedPost(string $slug, string $locale = 'en'): Post
{
    return Post::query()
        ->whereHas('translations', fn ($query) => $query->where(['locale' => $locale, 'field' => 'slug', 'value' => $slug]))
        ->with(['translations', 'categories.translations', 'tags.translations', 'cover'])
        ->sole();
}

function pngImage(int $width = 2): string
{
    $image = imagecreatetruecolor($width, 2);
    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

describe('access', function (): void {
    test('each action needs the import permission', function (string $method, string $route): void {
        $denied = User::factory()->create()->givePermissionTo(['blog.index', 'blog.store', 'blog.update', 'blog.destroy', 'blog.publish']);

        $this->json($method, route($route))->assertUnauthorized();
        $this->actingAs($denied)->json($method, route($route))->assertForbidden();
    })->with([
        ['POST', 'posts.import.test'],
        ['POST', 'posts.import.analyze'],
        ['POST', 'posts.import.start'],
        ['GET', 'posts.import.state'],
        ['POST', 'posts.import.cancel'],
    ]);

    test('the state of a run is only for the user who started it', function (): void {
        OldBlogFixtures::wordPress();
        runImport('wordpress', 'posts.import.analyze');
        $other = User::factory()->create()->givePermissionTo('blog.import');

        $this->actingAs($other)->getJson(route('posts.import.state'))->assertJsonPath('run', null);
    });

    test('an import needs the confirmation', function (): void {
        $this->actingAs($this->admin)
            ->postJson(route('posts.import.start'), importInput('wordpress', ['confirmed' => false]))
            ->assertJsonValidationErrors('confirmed');
    });
});

describe('connection', function (): void {
    test('only local addresses are accepted', function (string $host, string $error): void {
        $input = importInput('wordpress', ['driver' => 'mysql', 'host' => $host, 'port' => 1, 'database' => 'wp', 'username' => 'wp']);

        $this->actingAs($this->admin)->postJson(route('posts.import.test'), $input)->assertOk()->assertJson(['error' => $error]);
    })->with([
        'public address' => ['8.8.8.8', 'host_not_local'],
        'cloud metadata address' => ['169.254.169.254', 'host_not_local'],
        'any address' => ['0.0.0.0', 'host_not_local'],
        'unknown name' => ['missing.invalid', 'host_not_found'],
        'closed port on a local address' => ['127.0.0.1', 'connection_failed'],
    ]);

    test('a file outside the import folder is refused', function (): void {
        $input = importInput('wordpress', ['database' => '../secret.sqlite']);

        $this->actingAs($this->admin)->postJson(route('posts.import.test'), $input)->assertJsonValidationErrors('database');
    });

    test('the tables must belong to the chosen system', function (): void {
        OldBlogFixtures::october();

        $test = fn (array $input) => $this->actingAs($this->admin)->postJson(route('posts.import.test'), $input);

        $test(importInput('october'))->assertExactJson(['error' => null]);
        $test(importInput('wordpress', ['database' => 'october.sqlite']))->assertExactJson(['error' => 'wrong_source']);
        $test(importInput('october', ['database' => 'missing.sqlite']))->assertExactJson(['error' => 'file_not_found']);
    });

    test('the queued job does not show the password', function (): void {
        Queue::fake();
        $input = importInput('wordpress', ['driver' => 'mysql', 'host' => '127.0.0.1', 'username' => 'wp', 'password' => 'top-secret']);

        $response = $this->actingAs($this->admin)->postJson(route('posts.import.analyze'), $input)->assertAccepted();

        expect($response->content())->not->toContain('top-secret');
        Queue::connection('blog-import')->assertPushed(RunBlogImport::class, fn (RunBlogImport $job): bool => ! str_contains(serialize($job), 'top-secret'));
    });
});

describe('analysis', function (): void {
    test('it counts the records and changes nothing', function (): void {
        $db = OldBlogFixtures::october();
        OldBlogFixtures::rainLabTranslate($db);
        $db->table('backend_users')->insert(['id' => 1, 'email' => $this->admin->email]);
        $db->table('rainlab_blog_categories')->insert([['name' => 'News', 'slug' => 'news'], ['name' => '', 'slug' => 'broken']]);
        $db->table('rainlab_blog_posts')->insert([
            ['title' => 'One', 'slug' => 'one', 'user_id' => 1, 'published' => true, 'published_at' => '2024-01-01 00:00:00', 'content_html' => '<img src="/a.png"><img src="https://cdn.example/b.png">'],
            ['title' => 'Two', 'slug' => 'two', 'user_id' => null, 'published' => false, 'published_at' => null, 'content_html' => '<img src="/a.png">'],
            ['title' => ' ', 'slug' => 'three', 'user_id' => null, 'published' => false, 'published_at' => null, 'content_html' => ''],
        ]);
        $existing = Post::factory()->create();

        $run = runImport('october', 'posts.import.analyze');

        expect($run['status'])->toBe('completed')
            ->and($run['summary'])->toMatchArray([
                'posts' => 2, 'published' => 1, 'draft' => 1, 'categories' => 1, 'images' => 1, 'authors' => 2, 'matched_authors' => 1,
                'plugin' => 'rainlab_translate', 'skipped_languages' => ['de'], 'copied_locales' => ['az'], 'skipped_count' => 2,
                'deletes' => ['posts' => 1, 'categories' => 0, 'tags' => 0, 'series' => 0],
            ])
            ->and($run['summary']['skipped'])->toContain(['type' => 'post', 'id' => '3', 'reason' => 'missing_title'])
            ->and($existing->fresh())->not->toBeNull();
        Http::assertNothingSent();
    });

    test('an old site without posts stops before the import', function (): void {
        OldBlogFixtures::wordPress();
        $existing = Post::factory()->create();

        expect(runImport('wordpress'))->toMatchArray(['status' => 'failed', 'error' => 'no_posts'])
            ->and($existing->fresh())->not->toBeNull();
    });
});

describe('OctoberCMS', function (): void {
    test('it imports posts, the category tree and RainLab translations', function (): void {
        $db = OldBlogFixtures::october();
        OldBlogFixtures::rainLabTranslate($db);
        $db->table('rainlab_blog_categories')->insert([
            ['id' => 5, 'name' => 'News', 'slug' => 'news', 'parent_id' => null, 'nest_left' => 1],
            ['id' => 3, 'name' => 'Sport', 'slug' => 'sport', 'parent_id' => 5, 'nest_left' => 2],
            ['id' => 9, 'name' => 'Lost', 'slug' => 'lost', 'parent_id' => 77, 'nest_left' => 5],
        ]);
        $db->table('rainlab_blog_posts')->insert(['id' => 7, 'title' => 'Hello', 'slug' => 'hello', 'content' => '**Hi**', 'content_html' => '', 'excerpt' => 'Short', 'published' => true, 'published_at' => '2024-01-02 03:04:00']);
        $db->table('rainlab_blog_posts_categories')->insert(['post_id' => 7, 'category_id' => 3]);
        $db->table('rainlab_translate_attributes')->insert([
            ['locale' => 'ru', 'model_id' => '7', 'model_type' => 'RainLab\Blog\Models\Post', 'attribute_data' => json_encode(['title' => 'Привет', 'slug' => 'privet', 'content_html' => '<p>Мир</p>', 'excerpt' => ''])],
            ['locale' => 'de', 'model_id' => '7', 'model_type' => 'RainLab\Blog\Models\Post', 'attribute_data' => json_encode(['title' => 'Hallo'])],
        ]);

        expect(runImport('october')['status'])->toBe('completed');

        $post = importedPost('hello');
        $sport = $post->categories->sole();

        expect($post->status)->toBe(PostStatusEnum::Published)
            ->and($post->publish_date->toDateString())->toBe('2024-01-02')
            ->and($post->translationFor('en')->body)->toContain('<strong>Hi</strong>')
            ->and($post->translationFor('ru')->values)->toMatchArray(['title' => 'Привет', 'slug' => 'privet', 'body' => '<p>Мир</p>', 'excerpt' => 'Short'])
            ->and($post->translationFor('az')->title)->toBe('Hello')
            ->and($sport->translationFor('en')->name)->toBe('Sport')
            ->and($sport->parent->translationFor('en')->name)->toBe('News')
            ->and(Category::query()->whereIsRoot()->count())->toBe(2)
            ->and(Category::isBroken())->toBeFalse();
    });

    test('it imports the translations of newer versions', function (): void {
        $db = OldBlogFixtures::october();
        OldBlogFixtures::octoberCoreTranslations($db);
        $db->table('rainlab_blog_categories')->insert(['id' => 2, 'name' => 'News', 'slug' => 'news']);
        $db->table('rainlab_blog_posts')->insert(['id' => 7, 'title' => 'Hello', 'slug' => 'hello', 'content' => 'Hi', 'content_html' => '<p>Hi</p>']);
        $db->table('rainlab_blog_posts_categories')->insert(['post_id' => 7, 'category_id' => 2]);
        $translate = fn (string $model, int $id, string $attribute, string $value): array => ['model_type' => 'RainLab\Blog\Models\\'.$model, 'model_id' => $id, 'locale' => 'ru', 'attribute' => $attribute, 'value' => $value];
        $db->table('system_translate_attributes')->insert([
            $translate('Post', 7, 'title', 'Привет'),
            $translate('Post', 7, 'slug', 'privet'),
            $translate('Post', 7, 'content_html', '<p>Мир</p>'),
            $translate('Category', 2, 'name', 'Новости'),
        ]);

        expect(runImport('october')['status'])->toBe('completed');

        $post = importedPost('hello');

        expect($post->translationFor('ru')->values)->toMatchArray(['title' => 'Привет', 'slug' => 'privet', 'body' => '<p>Мир</p>'])
            ->and($post->translationFor('az')->title)->toBe('Hello')
            ->and($post->categories->sole()->translationFor('ru')->name)->toBe('Новости');
    });

    test('two-letter and three-letter codes in any case are the same language', function (string $azerbaijani, string $russian): void {
        $db = OldBlogFixtures::october();
        OldBlogFixtures::rainLabTranslate($db);
        $db->table('rainlab_translate_locales')->delete();
        $db->table('rainlab_translate_locales')->insert([
            ['code' => $azerbaijani, 'is_default' => true],
            ['code' => 'EN', 'is_default' => false],
            ['code' => $russian, 'is_default' => false],
        ]);
        $db->table('rainlab_blog_categories')->insert(['id' => 2, 'name' => 'Xəbərlər', 'slug' => 'xeberler']);
        $db->table('rainlab_blog_posts')->insert(['id' => 7, 'title' => 'Salam', 'slug' => 'salam', 'content_html' => '<p>Salam</p>']);
        $db->table('rainlab_blog_posts_categories')->insert(['post_id' => 7, 'category_id' => 2]);
        $db->table('rainlab_translate_attributes')->insert([
            ['locale' => 'EN', 'model_id' => '7', 'model_type' => 'RainLab\Blog\Models\Post', 'attribute_data' => json_encode(['title' => 'Hello'])],
            ['locale' => $russian, 'model_id' => '7', 'model_type' => 'RainLab\Blog\Models\Post', 'attribute_data' => json_encode(['title' => 'Привет'])],
            ['locale' => $russian, 'model_id' => '2', 'model_type' => 'RainLab\Blog\Models\Category', 'attribute_data' => json_encode(['name' => 'Новости'])],
        ]);

        expect(runImport('october', 'posts.import.analyze')['summary'])->toMatchArray(['skipped_languages' => [], 'copied_locales' => []])
            ->and(runImport('october')['status'])->toBe('completed');

        $post = importedPost('salam', 'az');

        expect($post->translationFor('az')->title)->toBe('Salam')
            ->and($post->translationFor('en')->title)->toBe('Hello')
            ->and($post->translationFor('ru')->title)->toBe('Привет')
            ->and($post->categories->sole()->translationFor('ru')->name)->toBe('Новости');
    })->with([['AZE', 'RUS'], ['aze', 'rus'], ['AZ', 'RU']]);

    test('categories in a loop become roots', function (): void {
        $db = OldBlogFixtures::october();
        $db->table('rainlab_blog_categories')->insert([
            ['id' => 1, 'name' => 'A', 'slug' => 'a', 'parent_id' => 2],
            ['id' => 2, 'name' => 'B', 'slug' => 'b', 'parent_id' => 1],
        ]);
        $db->table('rainlab_blog_posts')->insert(['title' => 'Post', 'slug' => 'post']);

        runImport('october');

        expect(Category::query()->count())->toBe(2)->and(Category::isBroken())->toBeFalse();
    });
});

describe('linked posts', function (): void {
    test('an iframe gives the public address of its post', function (string $src, string $network, string $url): void {
        expect(SocialEmbeds::find(["<p>Text</p><iframe width=\"560\" src=\"{$src}\"></iframe>"]))->toBe([['network' => $network, 'url' => $url]]);
    })->with([
        ['https://www.youtube.com/embed/dQw4w9WgXcQ?start=4&amp;rel=0', 'youtube', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
        ['//www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'youtube', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
        ['https://player.vimeo.com/video/76979871?title=0', 'vimeo', 'https://vimeo.com/76979871'],
        ['https://player.vimeo.com/video/76979871?title=0&amp;h=8272103f6e', 'vimeo', 'https://vimeo.com/76979871/8272103f6e'],
        ['https://www.instagram.com/p/CUbHfhpswxt/embed/captioned/?cr=1', 'instagram', 'https://www.instagram.com/p/CUbHfhpswxt/'],
        ['https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2Fzuck%2Fposts%2F10102577175875681&amp;width=500', 'facebook', 'https://www.facebook.com/zuck/posts/10102577175875681'],
        ['https://www.facebook.com/plugins/video.php?height=314&amp;href=https%3A%2F%2Fwww.facebook.com%2Ffacebook%2Fvideos%2F10153231379946729%2F', 'facebook', 'https://www.facebook.com/facebook/videos/10153231379946729/'],
        ['https://www.tiktok.com/embed/v2/6718335390845095173?lang=en', 'tiktok', 'https://www.tiktok.com/@_/video/6718335390845095173'],
        ['https://www.tiktok.com/player/v1/6718335390845095173', 'tiktok', 'https://www.tiktok.com/@_/video/6718335390845095173'],
        ['https://platform.twitter.com/embed/Tweet.html?dnt=true&amp;id=20&amp;theme=light', 'x', 'https://x.com/i/web/status/20'],
        ['https://www.linkedin.com/embed/feed/update/urn:li:share:6898694772484112384?compact=1', 'linkedin', 'https://www.linkedin.com/feed/update/urn:li:share:6898694772484112384'],
        ['https://t.me/durov/1?embed=1', 'telegram', 'https://t.me/durov/1'],
        ['https://www.threads.net/@zuck/post/CuXFPIeLLod/embed', 'threads', 'https://www.threads.com/@zuck/post/CuXFPIeLLod'],
        ['https://assets.pinterest.com/ext/embed.html?id=99360735500167749', 'pinterest', 'https://www.pinterest.com/pin/99360735500167749/'],
    ]);

    test('an iframe that is not one post is left out', function (string $html): void {
        expect(SocialEmbeds::find([$html]))->toBe([]);
    })->with([
        'map' => '<iframe src="https://www.google.com/maps/embed?pb=1"></iframe>',
        'playlist' => '<iframe src="https://www.youtube.com/embed/videoseries?list=PL1"></iframe>',
        'live channel' => '<iframe src="https://www.youtube.com/embed/live_stream?channel=UC1"></iframe>',
        'page plugin' => '<iframe src="https://www.facebook.com/plugins/page.php?href=https%3A%2F%2Fwww.facebook.com%2Fzuck"></iframe>',
        'other site in the Facebook plugin' => '<iframe src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fevil.example%2Fzuck%2Fposts%2F1"></iframe>',
        'other site with the name in its path' => '<iframe src="https://evil.example/www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
        'no address' => '<iframe></iframe>',
        'comment' => '<!-- <iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe> -->',
        'link' => '<a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ">Video</a>',
    ]);

    test('an iframe that loads late counts, and the list stops at the limit', function (): void {
        config(['modules.blog.social_posts_max' => 2]);
        $iframe = fn (int $id): string => "<iframe src=\"about:blank\" data-src=\"https://player.vimeo.com/video/{$id}\"></iframe>";

        expect(array_column(SocialEmbeds::find([$iframe(1).$iframe(1).$iframe(2).$iframe(3)]), 'url'))->toBe(['https://vimeo.com/1', 'https://vimeo.com/2']);
    });

    test('OctoberCMS posts keep the posts of every language once, the default language first', function (): void {
        $db = OldBlogFixtures::october();
        OldBlogFixtures::rainLabTranslate($db);
        $video = fn (int $id): string => "<iframe src=\"https://player.vimeo.com/video/{$id}\"></iframe>";
        $db->table('rainlab_blog_posts')->insert(['id' => 7, 'title' => 'Hello', 'slug' => 'hello', 'content_html' => '<p>Hi</p>'.$video(1).$video(2)]);
        $db->table('rainlab_translate_attributes')->insert([
            ['locale' => 'ru', 'model_id' => '7', 'model_type' => 'RainLab\Blog\Models\Post', 'attribute_data' => json_encode(['title' => 'Привет', 'slug' => 'privet', 'content_html' => '<p>Мир</p>'.$video(3).$video(1)])],
        ]);

        expect(runImport('october')['status'])->toBe('completed');

        $post = importedPost('hello');

        expect(array_column($post->social_posts, 'url'))->toBe(['https://vimeo.com/1', 'https://vimeo.com/2', 'https://vimeo.com/3'])
            ->and($post->translationFor('en')->body)->toBe('<p>Hi</p>')
            ->and($post->translationFor('ru')->body)->toBe('<p>Мир</p>');
    });

    test('OctoberCMS posts with only Markdown lose no iframe', function (): void {
        $db = OldBlogFixtures::october();
        $db->table('rainlab_blog_posts')->insert(['title' => 'Hello', 'slug' => 'hello', 'content_html' => '', 'content' => "**Hi**\n\n<iframe src=\"https://www.youtube.com/embed/dQw4w9WgXcQ\"></iframe>\n\n`<iframe src=\"https://player.vimeo.com/video/1\"></iframe>`"]);

        expect(runImport('october')['status'])->toBe('completed');

        $post = importedPost('hello');

        expect($post->social_posts)->toBe([['network' => 'youtube', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']])
            ->and($post->translationFor('en')->body)->toContain('<strong>Hi</strong>')->toContain('<code>&lt;iframe')->not->toContain('youtube');
    });

    test('a WordPress post gets its linked post, and an editor can save it again', function (): void {
        $db = OldBlogFixtures::wordPress();
        OldBlogFixtures::post($db, ['post_title' => 'Video', 'post_name' => 'video', 'post_content' => "Before\n\n<iframe src=\"https://www.tiktok.com/embed/v2/6718335390845095173\"></iframe>\n\nAfter"]);
        OldBlogFixtures::post($db, ['post_title' => 'Plain', 'post_name' => 'plain', 'post_content' => 'Text']);

        expect(runImport('wordpress')['status'])->toBe('completed');

        $post = importedPost('video');
        $socialPosts = [['network' => 'tiktok', 'url' => 'https://www.tiktok.com/@_/video/6718335390845095173']];

        expect($post->social_posts)->toBe($socialPosts)
            ->and($post->translationFor('en')->body)->toContain('Before')->toContain('After')->not->toContain('iframe')
            ->and(importedPost('plain')->social_posts)->toBe([]);

        $this->put(route('posts.update', $post), [
            'status' => 'draft',
            'social_posts' => $post->social_posts,
            'translations' => array_fill_keys(['az', 'en', 'ru'], ['title' => 'Video', 'slug' => 'video']),
        ])->assertSessionHasNoErrors();

        expect($post->fresh()->social_posts)->toBe($socialPosts);
    });
});

describe('WordPress', function (): void {
    test('it imports content, terms, statuses and authors', function (): void {
        $this->travelTo('2024-06-01 12:00:00');
        $author = User::factory()->create(['email' => 'writer@old.example']);
        $db = OldBlogFixtures::wordPress();
        $db->table('users')->insert([['ID' => 4, 'user_email' => 'Writer@old.example'], ['ID' => 5, 'user_email' => 'gone@old.example']]);
        $live = OldBlogFixtures::post($db, ['post_title' => 'Rock &amp; Roll', 'post_name' => '%d1%80%d0%be%d0%ba', 'post_author' => 4, 'post_content' => "First\n\nSecond [my_widget id=\"3\"]line<script>alert(1)</script>"]);
        OldBlogFixtures::post($db, ['post_title' => 'Later', 'post_name' => 'later', 'post_author' => 5, 'post_status' => 'future', 'post_date_gmt' => '2024-07-01 10:00:00']);

        foreach (['private', 'pending', 'draft'] as $status) {
            OldBlogFixtures::post($db, ['post_title' => $status, 'post_name' => $status, 'post_status' => $status, 'post_date_gmt' => '0000-00-00 00:00:00']);
        }

        OldBlogFixtures::post($db, ['post_title' => 'Locked', 'post_name' => 'locked', 'post_password' => 'x']);
        OldBlogFixtures::post($db, ['post_title' => 'Trash', 'post_name' => 'trash', 'post_status' => 'trash']);
        OldBlogFixtures::post($db, ['post_title' => 'Page', 'post_name' => 'page', 'post_type' => 'page']);
        $parent = OldBlogFixtures::term($db, 'category', 'Music', 'music');
        OldBlogFixtures::term($db, 'category', 'Rock', 'rock', [$live], $parent);
        OldBlogFixtures::term($db, 'post_tag', 'Loud', 'loud', [$live]);

        expect(runImport('wordpress')['status'])->toBe('completed');

        $post = importedPost('rok');

        expect(Post::query()->count())->toBe(6)
            ->and($post->translationFor('en')->title)->toBe('Rock & Roll')
            ->and($post->translationFor('en')->body)->toContain('<p>First</p>')->toContain('Second line')->not->toContain('script')->not->toContain('my_widget')
            ->and($post->author_id)->toBe($author->id)
            ->and($post->categories->sole()->parent->translationFor('en')->name)->toBe('Music')
            ->and($post->tags->sole()->translationFor('ru')->slug)->toBe('loud')
            ->and(importedPost('later')->status)->toBe(PostStatusEnum::Scheduled)
            ->and(importedPost('later')->author_id)->toBe($this->admin->id);

        foreach (['private', 'pending', 'draft', 'locked'] as $slug) {
            expect(importedPost($slug)->status)->toBe(PostStatusEnum::Draft);
        }
    });

    test('equal slugs stay unique in each language', function (): void {
        $db = OldBlogFixtures::wordPress();
        OldBlogFixtures::post($db, ['post_title' => 'A', 'post_name' => 'same']);
        OldBlogFixtures::post($db, ['post_title' => 'B', 'post_name' => 'same']);
        OldBlogFixtures::post($db, ['post_title' => '你', 'post_name' => '']);

        expect(runImport('wordpress')['status'])->toBe('completed')
            ->and(importedPost('same')->translationFor('en')->title)->toBe('A')
            ->and(importedPost('same-2', 'ru')->translationFor('en')->title)->toBe('B')
            ->and(Post::query()->count())->toBe(3);
    });

    test('Polylang rows of one group become one post', function (): void {
        $db = OldBlogFixtures::wordPress();
        OldBlogFixtures::option($db, 'polylang', ['default_lang' => 'en']);
        $english = OldBlogFixtures::post($db, ['post_title' => 'Hello', 'post_name' => 'hello']);
        $russian = OldBlogFixtures::post($db, ['post_title' => 'Привет', 'post_name' => 'privet']);
        $single = OldBlogFixtures::post($db, ['post_title' => 'Только', 'post_name' => 'tolko']);
        OldBlogFixtures::term($db, 'language', 'English', 'en', [$english]);
        OldBlogFixtures::term($db, 'language', 'Русский', 'ru', [$russian, $single]);
        OldBlogFixtures::term($db, 'post_translations', 'pll_1', 'pll_1', [$english, $russian], description: serialize(['en' => $english, 'ru' => $russian]));
        $german = OldBlogFixtures::post($db, ['post_title' => 'Nur Deutsch', 'post_name' => 'nur-deutsch']);
        OldBlogFixtures::term($db, 'language', 'Deutsch', 'de', [$german]);
        $news = OldBlogFixtures::term($db, 'category', 'News', 'news', [$english]);
        $novosti = OldBlogFixtures::term($db, 'category', 'Новости', 'novosti', [$russian]);
        // The language of a single term is in its own taxonomy, with a prefixed slug.
        $germanTag = OldBlogFixtures::term($db, 'post_tag', 'Reise', 'reise', [$english]);
        OldBlogFixtures::term($db, 'term_language', 'Deutsch', 'pll_de', [$germanTag]);
        OldBlogFixtures::term($db, 'term_translations', 'pll_2', 'pll_2', description: serialize(['en' => $news, 'ru' => $novosti]));

        expect(runImport('wordpress', 'posts.import.analyze')['summary']['skipped'])
            ->toBe([
                ['type' => 'tag', 'id' => (string) $germanTag, 'reason' => 'unsupported_language'],
                ['type' => 'post', 'id' => (string) $german, 'reason' => 'unsupported_language'],
            ])
            ->and(runImport('wordpress')['status'])->toBe('completed');

        $post = importedPost('hello');

        expect(Post::query()->count())->toBe(2)
            ->and($post->translationFor('ru')->slug)->toBe('privet')
            ->and($post->categories->sole()->translationFor('ru')->name)->toBe('Новости')
            ->and(importedPost('tolko', 'ru')->translationFor('en')->title)->toBe('Только');
    });

    test('WPML rows with one trid become one post', function (): void {
        $db = OldBlogFixtures::wordPress();
        OldBlogFixtures::option($db, 'icl_sitepress_settings', ['default_language' => 'az']);
        $azerbaijani = OldBlogFixtures::post($db, ['post_title' => 'Salam', 'post_name' => 'salam']);
        $english = OldBlogFixtures::post($db, ['post_title' => 'Hello', 'post_name' => 'hello']);
        $xeber = OldBlogFixtures::term($db, 'category', 'Xəbər', 'xeber', [$azerbaijani]);
        $news = OldBlogFixtures::term($db, 'category', 'News', 'news', [$english]);
        $db->getSchemaBuilder()->create('icl_translations', function ($table): void {
            $table->id('translation_id');
            $table->string('element_type');
            $table->unsignedBigInteger('element_id')->nullable();
            $table->unsignedBigInteger('trid');
            $table->string('language_code');
        });
        // WPML points to the taxonomy id of a term, not to its term id.
        $db->table('icl_translations')->insert([
            ['element_type' => 'post_post', 'element_id' => $azerbaijani, 'trid' => 1, 'language_code' => 'az'],
            ['element_type' => 'post_post', 'element_id' => $english, 'trid' => 1, 'language_code' => 'en'],
            ['element_type' => 'tax_category', 'element_id' => $xeber + 1000, 'trid' => 2, 'language_code' => 'az'],
            ['element_type' => 'tax_category', 'element_id' => $news + 1000, 'trid' => 2, 'language_code' => 'en'],
        ]);

        expect(runImport('wordpress')['status'])->toBe('completed');

        $post = Post::query()->with(['translations', 'categories.translations'])->sole();

        expect($post->translationFor('en')->title)->toBe('Hello')
            ->and($post->translationFor('ru')->title)->toBe('Salam')
            ->and($post->categories->sole()->translationFor('en')->name)->toBe('News');
    });

    test('qTranslate blocks are split by language', function (): void {
        $db = OldBlogFixtures::wordPress();
        OldBlogFixtures::option($db, 'qtranslate_default_language', 'en');
        OldBlogFixtures::option($db, 'qtranslate_enabled_languages', ['en', 'ru']);
        OldBlogFixtures::option($db, 'qtranslate_term_name', ['News' => ['en' => 'News', 'ru' => 'Новости']]);
        $id = OldBlogFixtures::post($db, ['post_title' => '[:en]Hello[:ru]Привет[:]', 'post_name' => 'hello', 'post_content' => '<!--:en-->World<!--:--><!--:ru-->Мир<!--:-->']);
        OldBlogFixtures::term($db, 'category', 'News', 'news', [$id]);

        expect(runImport('wordpress')['status'])->toBe('completed');

        $post = importedPost('hello');

        expect($post->translationFor('en')->values)->toMatchArray(['title' => 'Hello', 'body' => '<p>World</p>'])
            ->and($post->translationFor('ru')->values)->toMatchArray(['title' => 'Привет', 'body' => '<p>Мир</p>'])
            ->and($post->categories->sole()->translationFor('ru')->name)->toBe('Новости');
    });

    test('TranslatePress strings replace the matching text', function (): void {
        $db = OldBlogFixtures::wordPress();
        OldBlogFixtures::option($db, 'trp_settings', ['default-language' => 'en_US', 'translation-languages' => ['en_US', 'ru_RU']]);
        $db->getSchemaBuilder()->create('trp_dictionary_en_us_ru_ru', function ($table): void {
            $table->id();
            $table->text('original');
            $table->text('translated')->nullable();
            $table->integer('status');
        });
        // The stored original has the curly quote of the rendered page.
        $db->table('trp_dictionary_en_us_ru_ru')->insert([
            ['original' => 'Hello', 'translated' => 'Привет', 'status' => 2],
            ['original' => 'It’s <new>', 'translated' => 'x', 'status' => 2],
            ['original' => 'It’s here', 'translated' => 'Это здесь', 'status' => 1],
            ['original' => 'Later', 'translated' => 'Потом', 'status' => 0],
        ]);
        OldBlogFixtures::post($db, ['post_title' => 'Hello', 'post_name' => 'hello', 'post_content' => "It's here\n\nLater"]);

        expect(runImport('wordpress')['status'])->toBe('completed')
            ->and(importedPost('hello')->translationFor('ru')->values)->toMatchArray(['title' => 'Привет'])
            ->and(importedPost('hello')->translationFor('ru')->body)->toContain('<p>Это здесь</p>')->toContain('<p>Later</p>');
    });
});

describe('images', function (): void {
    test('images of the old site go to the media library and the rest keep their address', function (): void {
        $shared = Media::factory()->create(['checksum' => hash('sha256', pngImage(5)), 'visibility' => MediaVisibilityEnum::Public]);
        Http::swap(new HttpFactory);
        Http::preventStrayRequests();
        Http::fake([
            'local.test:8080/wp-content/uploads/cover.png' => Http::response(pngImage(3)),
            'local.test:8080/wp-content/uploads/known.png' => Http::response(pngImage(5)),
            'local.test:8080/moved.png' => Http::response('', 302, ['Location' => 'http://169.254.169.254/secret.png']),
            'local.test:8080/fake.png' => Http::response('<html>not an image</html>'),
        ]);
        $db = OldBlogFixtures::wordPress();
        $id = OldBlogFixtures::post($db, ['post_title' => 'Images', 'post_name' => 'images', 'post_content' => '<!-- wp:html -->'
            .'<img src="https://old.example/wp-content/uploads/known.png" srcset="https://old.example/small.png 300w">'
            .'<img src="/moved.png"><img src="/fake.png"><img src="https://cdn.example/far.png">']);
        $db->table('postmeta')->insert([
            ['post_id' => $id, 'meta_key' => '_thumbnail_id', 'meta_value' => '99'],
            ['post_id' => 99, 'meta_key' => '_wp_attached_file', 'meta_value' => 'cover.png'],
        ]);

        // The content names the live domain. The files come from the address that the user gave.
        $run = runImport('wordpress', changes: ['site_url' => 'http://local.test:8080']);

        $post = importedPost('images');
        $body = $post->translationFor('en')->body;

        expect($run['status'])->toBe('completed')
            ->and($run['summary'])->toMatchArray(['images' => 2, 'missing_images' => 2])
            ->and($post->cover->sole()->visibility)->toBe(MediaVisibilityEnum::Public)
            ->and($body)->toContain('src="/media/'.$shared->uuid.'"')
            ->toContain('src="http://local.test:8080/moved.png"')
            ->toContain('src="http://local.test:8080/fake.png"')
            ->toContain('src="https://cdn.example/far.png"')
            ->not->toContain('srcset')
            ->and(Media::query()->count())->toBe(2);
        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '169.254') || str_contains($request->url(), 'cdn.example'));
    });
});

describe('replacing the blog', function (): void {
    beforeEach(function (): void {
        $this->old = Post::factory()->create(['series_id' => Series::factory()->create()->id]);
        $this->old->categories()->attach(Category::factory()->create());
        $this->old->tags()->attach(Tag::factory()->create());

        Http::swap(new HttpFactory);
        Http::fake(['*' => Http::response(pngImage())]);
        $db = OldBlogFixtures::wordPress();
        OldBlogFixtures::post($db, ['post_title' => 'New', 'post_name' => 'new', 'post_content' => '<img src="/a.png">']);
    });

    test('the old blog goes with everything that belongs to it, in one log entry', function (): void {
        $link = ['created_at' => now(), 'updated_at' => now()];
        DB::table('mediables')->insert(['media_id' => Media::factory()->create()->id, 'mediable_type' => 'post', 'mediable_id' => $this->old->id, 'collection' => 'cover', 'position' => 0, ...$link]);
        DB::table('seo_meta')->insert(['metable_type' => 'post', 'metable_id' => $this->old->id, 'locale' => 'en', ...$link]);
        DB::table('post_revisions')->insert(['post_id' => $this->old->id, 'snapshot' => '{}']);
        ActivityLog::query()->delete();

        expect(runImport('wordpress')['status'])->toBe('completed')
            ->and(Post::query()->pluck('id')->all())->not->toContain($this->old->id)->toHaveCount(1)
            ->and([Series::query()->count(), Category::query()->count(), Tag::query()->count()])->toBe([0, 0, 0])
            ->and([DB::table('mediables')->count(), DB::table('seo_meta')->count(), DB::table('post_revisions')->count()])->toBe([0, 0, 0])
            ->and(DB::table('model_translations')->whereIn('translatable_type', ['series', 'category', 'tag'])->count())->toBe(0)
            ->and(DB::table('model_translations')->where(['translatable_type' => 'post', 'translatable_id' => $this->old->id])->count())->toBe(0)
            ->and(ActivityLog::query()->get(['event', 'causer_id'])->map->only(['event', 'causer_id'])->all())->toBe([['event' => 'imported', 'causer_id' => $this->admin->id]])
            ->and(File::exists($this->folder.'/runs'))->toBeTrue()
            ->and(File::directories($this->folder.'/runs'))->toBe([]);
    });

    test('an error rolls everything back and removes the new files', function (): void {
        DB::statement("ALTER TABLE posts ADD CONSTRAINT stop_import CHECK (publish_date <> '2024-05-01')");

        expect(runImport('wordpress'))->toMatchArray(['status' => 'failed', 'error' => 'unexpected']);

        expectOldBlog($this->old);
    });

    test('a cancel during the save rolls everything back and removes the new files', function (): void {
        Event::listen(BlogImportProgressed::class, function (BlogImportProgressed $event): void {
            if ($event->state['step'] === BlogImportStepEnum::Saving->value && $event->state['current'] > 0) {
                app(BlogImportServiceContract::class)->cancel($this->admin->id);
            }
        });

        expect(runImport('wordpress'))->toMatchArray(['status' => 'cancelled', 'error' => null]);

        expectOldBlog($this->old);
    });

    test('a run finishes when the blog module goes off while it works', function (): void {
        Event::listen(BlogImportProgressed::class, function (BlogImportProgressed $event): void {
            if ($event->state['step'] === BlogImportStepEnum::Saving->value) {
                modules('blog')->disable();
            }
        });

        $this->actingAs($this->admin)->postJson(route('posts.import.start'), importInput('wordpress'))->assertAccepted();

        expect(modules('blog')->isDisabled())->toBeTrue()
            ->and(Post::query()->pluck('id')->all())->not->toContain($this->old->id)->toHaveCount(1);

        $this->postJson(route('posts.import.start'), importInput('wordpress'))->assertForbidden();

        modules('blog')->enable();

        expect($this->getJson(route('posts.import.state'))->json('run.status'))->toBe('completed');
    });

    test('only one run works at a time, and a run without a worker can be cancelled', function (): void {
        Queue::fake();
        $start = fn () => $this->actingAs($this->admin)->postJson(route('posts.import.analyze'), importInput('wordpress'));

        $start()->assertAccepted();
        $start()->assertConflict()->assertJson(['run' => null, 'error' => 'busy']);

        $this->travel(6)->minutes();
        $this->postJson(route('posts.import.cancel'))->assertJsonPath('run.status', 'cancelled');
    });

    test('a stopped worker leaves no files and no running state', function (): void {
        Queue::fake();
        $run = $this->actingAs($this->admin)->postJson(route('posts.import.start'), importInput('wordpress'))->json('run');
        Storage::disk('public')->put('media/orphan.png', 'x');
        File::ensureDirectoryExists("{$this->folder}/runs/{$run['id']}");
        File::put("{$this->folder}/runs/{$run['id']}/new-files", json_encode(['uuid' => (string) Str::uuid(), 'disk' => 'public', 'path' => 'media/orphan.png'])."\n");

        (new RunBlogImport($run['id'], $this->admin->id, BlogImportKindEnum::Import, ''))->failed();

        Storage::disk('public')->assertMissing('media/orphan.png');
        $this->getJson(route('posts.import.state'))->assertJsonPath('run.status', 'failed');
    });
});

function expectOldBlog(Post $old): void
{
    expect(Post::query()->pluck('id')->all())->toBe([$old->id])
        ->and($old->fresh()->categories()->count())->toBe(1)
        ->and(Media::query()->withTrashed()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
}
