<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Events\BlogImportProgressed;
use Tagler\Modules\Blog\Jobs\LoadBlogDump;
use Tagler\Modules\Blog\Models\BlogImportDump;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServerContract;
use Tagler\Modules\Blog\Services\Contracts\BlogImportServiceContract;
use Tagler\Modules\Blog\Support\Import\BlogImportFiles;
use Tagler\Modules\Blog\Support\Import\BlogImportState;
use Tests\Support\FakeDumpServer;
use Tests\Support\OldBlogFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');

    $this->folder = sys_get_temp_dir().'/blog-dump-'.uniqid();
    File::ensureDirectoryExists($this->folder);
    config([
        'modules.blog.import.sqlite_path' => $this->folder,
        'modules.blog.import.temporary_path' => $this->folder.'/runs',
        'modules.blog.import.cache_store' => 'array',
        'modules.media.chunked_upload.path' => $this->folder.'/uploads',
        'queue.connections.blog-import.driver' => 'sync',
    ]);
    Http::preventStrayRequests();

    $this->server = new FakeDumpServer;
    $this->app->instance(BlogDumpServerContract::class, $this->server);
});

afterEach(fn () => File::deleteDirectory($this->folder));

/**
 * The fake server has no tables, so the check of the new login gets its answer here.
 */
function fakeConnectionCheck(?BlogImportErrorEnum $error = null): void
{
    $service = Mockery::mock(app(BlogImportServiceContract::class));
    $service->shouldReceive('test')->andReturn($error);
    app()->instance(BlogImportServiceContract::class, $service);
}

function uploadDump(string $source = 'october'): TestResponse
{
    $id = (string) Str::uuid();
    test()->actingAs(test()->admin)->post(route('posts.import.dump.upload'), [
        'upload_id' => $id, 'offset' => 0, 'chunk' => UploadedFile::fake()->createWithContent('chunk', 'SELECT 1;'),
    ])->assertOk()->assertExactJson(['received' => 9]);

    return test()->postJson(route('posts.import.dump.load'), ['source' => $source, 'upload_id' => $id, 'file_name' => 'old.sql']);
}

/**
 * @return array<string, mixed>
 */
function dumpRun(): array
{
    return test()->getJson(route('posts.import.state'))->json('run');
}

/**
 * An import that used the dump. The SQLite file stands in for its database.
 */
function importFromDump(): BlogImportDump
{
    $dump = BlogImportDump::factory()->create(['database' => 'october.sqlite', 'username' => 'reader']);
    test()->server->names = ['october.sqlite'];
    OldBlogFixtures::october()->table('rainlab_blog_posts')->insert(['title' => 'One', 'slug' => 'one', 'published' => false]);
    test()->actingAs(test()->admin)->postJson(route('posts.import.start'), [
        'source' => 'october', 'driver' => 'sqlite', 'database' => 'october.sqlite', 'username' => 'reader', 'prefix' => '',
        'site_url' => 'https://old.example', 'confirmed' => true,
    ])->assertAccepted();

    return $dump;
}

test('each action needs the import permission', function (string $method, string $route, array $parameters = []): void {
    $denied = User::factory()->create()->givePermissionTo(['blog.index', 'blog.store']);

    $this->json($method, route($route, $parameters))->assertUnauthorized();
    $this->actingAs($denied)->json($method, route($route, $parameters))->assertForbidden();
})->with([
    ['POST', 'posts.import.dump.upload'],
    ['POST', 'posts.import.dump.load'],
    ['DELETE', 'posts.import.dump.drop'],
    ['GET', 'posts.import.dump.show', ['source' => 'october']],
]);

describe('load', function (): void {
    test('it saves the connection data and shows them only on request', function (): void {
        Event::fake([BlogImportProgressed::class]);
        fakeConnectionCheck();
        $this->server->prefix = 'wp_';
        config(['database.connections.wordpress_connection.host' => 'dump-server']);

        $response = uploadDump('wordpress')->assertAccepted();
        $run = dumpRun();
        $dump = BlogImportDump::query()->sole();

        expect($run)->toMatchArray(['kind' => 'dump', 'source' => 'wordpress', 'status' => 'completed'])
            ->and($this->server->names)->toBe([$dump->database])
            ->and($dump->database)->toStartWith('wordpress_')
            ->and($dump->getRawOriginal('password'))->not->toContain('dump-secret')
            ->and($response->content().json_encode($run))->not->toContain('dump-secret')
            ->and(File::allFiles($this->folder))->toBe([]);
        Event::assertNotDispatched(BlogImportProgressed::class, fn (BlogImportProgressed $event): bool => str_contains((string) json_encode($event->state), 'dump-secret'));

        $this->getJson(route('posts.import.dump.show', 'wordpress'))->assertOk()->assertJson([
            'error' => null,
            'dump' => ['file_name' => 'old.sql', 'driver' => 'mysql', 'host' => 'dump-server', 'port' => '3306', 'database' => $dump->database, 'username' => $dump->database, 'password' => 'dump-secret', 'prefix' => 'wp_'],
        ]);
        $this->getJson(route('posts.import.dump.show', 'october'))->assertJsonPath('dump', null);
    });

    test('a new dump replaces the old one of the same system only', function (): void {
        fakeConnectionCheck();
        uploadDump();
        uploadDump('wordpress');
        $first = BlogImportDump::query()->where('source', 'october')->sole();

        uploadDump();

        $names = BlogImportDump::query()->pluck('database')->all();
        expect($names)->toHaveCount(2)->not->toContain($first->database)
            ->and($this->server->names)->toEqualCanonicalizing($names);
    });

    test('a failed load keeps the old dump and leaves nothing behind', function (Closure $break, string $error): void {
        $old = BlogImportDump::factory()->create();
        $this->server->names = [$old->database];
        $break();

        uploadDump()->assertAccepted();

        expect(dumpRun())->toMatchArray(['status' => 'failed', 'error' => $error])
            ->and(BlogImportDump::query()->sole()->database)->toBe($old->database)
            ->and($this->server->names)->toBe([$old->database])
            ->and(File::allFiles($this->folder))->toBe([]);
    })->with([
        'bad statement' => [fn () => test()->server->loadError = BlogImportErrorEnum::DumpFailed, 'dump_failed'],
        'other system' => [fn () => test()->server->prefix = null, 'wrong_source'],
        'missing tables' => [fn () => fakeConnectionCheck(BlogImportErrorEnum::WrongSource), 'wrong_source'],
    ]);

    test('a cancel stops the load and keeps the old dump', function (): void {
        $old = BlogImportDump::factory()->create();
        $this->server->names = [$old->database];
        $this->server->whileLoading = fn () => app(BlogImportState::class)->cancel(test()->admin->id);

        uploadDump();

        expect(dumpRun()['status'])->toBe('cancelled')->and($this->server->names)->toBe([$old->database]);
    });

    test('a stopped worker leaves no database and no upload', function (): void {
        $runId = app(BlogImportState::class)->start($this->admin->id, BlogImportKindEnum::Dump, BlogImportSourceEnum::October);
        $uploadId = (string) Str::uuid();
        $upload = "{$this->folder}/uploads/blog-dump/{$this->admin->id}/{$uploadId}";
        File::ensureDirectoryExists(dirname($upload));
        File::put($upload, 'x');
        app(BlogImportFiles::class)->rememberDump($runId, BlogImportSourceEnum::October, 'october_half');
        $this->server->names = ['october_half'];

        (new LoadBlogDump($runId, $this->admin->id, BlogImportSourceEnum::October, $uploadId, 'old.sql'))->failed();

        expect($this->server->names)->toBe([])->and($upload)->not->toBeFile()
            ->and($this->actingAs($this->admin)->getJson(route('posts.import.state'))->json('run.status'))->toBe('failed');
    });

    test('it does not start without a server, without an upload or during another run', function (): void {
        Queue::fake();
        $this->server->unavailable = BlogImportErrorEnum::DumpServer;
        uploadDump()->assertOk()->assertJson(['error' => 'dump_server']);
        $this->getJson(route('posts.import.dump.show', 'october'))->assertJsonPath('error', 'dump_server');

        $this->server->unavailable = null;
        $this->postJson(route('posts.import.dump.load'), ['source' => 'october', 'upload_id' => (string) Str::uuid(), 'file_name' => 'x'])
            ->assertOk()->assertJson(['error' => 'dump_invalid']);

        uploadDump()->assertAccepted();
        uploadDump()->assertConflict()->assertJson(['error' => 'busy']);
    });

    test('the whole upload has a size limit', function (): void {
        config(['modules.blog.import.dump.max_megabytes' => 1]);

        $this->actingAs($this->admin)->postJson(route('posts.import.dump.upload'), [
            'upload_id' => (string) Str::uuid(), 'offset' => 1024 * 1024, 'chunk' => UploadedFile::fake()->createWithContent('chunk', 'x'),
        ])->assertJsonValidationErrors('chunk');
    });
});

describe('drop', function (): void {
    test('it deletes the database that the last import used', function (): void {
        $dump = importFromDump();
        expect(dumpRun()['summary']['dump_id'])->toBe($dump->id);

        $this->deleteJson(route('posts.import.dump.drop'))->assertOk()->assertExactJson(['error' => null]);

        expect($this->server->names)->toBe([])->and(BlogImportDump::query()->count())->toBe(0)
            ->and(ActivityLog::query()->where('event', 'import_dump_dropped')->count())->toBe(1);
        $this->deleteJson(route('posts.import.dump.drop'))->assertNotFound();
    });

    test('it needs a completed import of the same user from this dump', function (Closure $prepare): void {
        $prepare();
        $names = $this->server->names;

        $this->deleteJson(route('posts.import.dump.drop'))->assertNotFound();

        expect($this->server->names)->toBe($names)->and(BlogImportDump::query()->count())->toBe(1);
    })->with([
        'no run' => [function (): void {
            BlogImportDump::factory()->create();
            test()->actingAs(test()->admin);
        }],
        'only a load' => [function (): void {
            fakeConnectionCheck();
            uploadDump();
        }],
        'other user' => [function (): void {
            importFromDump();
            test()->actingAs(User::factory()->create()->givePermissionTo('blog.import'));
        }],
        'active run' => [function (): void {
            importFromDump();
            app(BlogImportState::class)->start(test()->admin->id, BlogImportKindEnum::Analysis, BlogImportSourceEnum::October);
        }],
        'newer dump' => [function (): void {
            importFromDump()->delete();
            BlogImportDump::factory()->create();
        }],
    ]);

    test('an import from another database has no dump', function (): void {
        importFromDump();
        BlogImportDump::query()->update(['username' => 'someone-else']);
        $this->postJson(route('posts.import.start'), [
            'source' => 'october', 'driver' => 'sqlite', 'database' => 'october.sqlite', 'username' => 'reader', 'prefix' => '',
            'site_url' => 'https://old.example', 'confirmed' => true,
        ])->assertAccepted();

        expect(dumpRun()['summary']['dump_id'])->toBeNull();
    });

    test('a server error keeps the record', function (): void {
        importFromDump();
        $this->server->dropError = BlogImportErrorEnum::DumpServer;

        $this->deleteJson(route('posts.import.dump.drop'))->assertOk()->assertExactJson(['error' => 'dump_server']);

        expect(BlogImportDump::query()->count())->toBe(1);
    });
});
