<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Models\MediaFolder;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Models\Setting;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Enums\TransferTableEnum;
use Tagler\Modules\Transfer\Events\TransferProgressed;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use Tagler\Modules\Transfer\Jobs\RunTransfer;
use Tagler\Modules\Transfer\Policies\TransferRunPolicy;
use Tagler\Modules\Transfer\Repositories\TransferRepository;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;
use Tagler\Modules\Transfer\Support\TransferRun;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');

    $this->folder = sys_get_temp_dir().'/transfer-'.uniqid();
    File::ensureDirectoryExists($this->folder);
    config([
        'app.url' => 'https://old.example',
        'modules.transfer.path' => $this->folder.'/transfer',
        'modules.media.chunked_upload.path' => $this->folder.'/uploads',
        'queue.connections.blog-import.driver' => 'sync',
    ]);

    Storage::fake('public');
    Storage::fake('local');
});

afterEach(fn () => File::deleteDirectory($this->folder));

function storedMedia(string $name, MediaVisibilityEnum $visibility, array $attributes = []): Media
{
    $disk = $visibility === MediaVisibilityEnum::Public ? 'public' : 'local';
    $conversion = "media/{$name}-thumbnail.png";
    Storage::disk($disk)->put("media/{$name}.png", "file {$name}");
    Storage::disk($disk)->put($conversion, "thumbnail {$name}");

    return Media::factory()->create([
        'disk' => $disk,
        'path' => "media/{$name}.png",
        'visibility' => $visibility,
        'metadata' => ['conversions' => ['thumbnail' => ['path' => $conversion, 'mime_type' => 'image/png', 'width' => 1, 'height' => 1]]],
        ...$attributes,
    ]);
}

/**
 * Exports the current database and returns the path of the zip.
 */
function exportZip(): string
{
    $path = test()->folder.'/site.zip';
    File::delete($path);
    app(TransferServiceContract::class)->run(TransferKindEnum::Export, $path);

    return $path;
}

function importZip(string $path, ?User $user = null): void
{
    app(TransferServiceContract::class)->run(TransferKindEnum::Import, $path, $user);
}

function importError(string $path): TransferErrorEnum
{
    try {
        importZip($path);
    } catch (TransferException $exception) {
        return $exception->error;
    }

    throw new RuntimeException('The import did not fail.');
}

/**
 * Changes one entry of a zip.
 *
 * @param  Closure(string): string  $change
 */
function changeEntry(string $path, string $entry, Closure $change): void
{
    $zip = new ZipArchive;
    $zip->open($path);
    $content = $change((string) $zip->getFromName($entry));
    $zip->addFromString($entry, $content);
    $zip->close();
}

/**
 * @return array<string, list<array<string, mixed>>>
 */
function allRows(): array
{
    return collect(TransferTableEnum::cases())
        ->mapWithKeys(fn (TransferTableEnum $table): array => [$table->value => DB::table($table->value)
            ->when($table->morphColumn(), fn ($query, $column) => $query->where($column, '!=', 'user')->orderBy($column))
            ->orderBy($table->keyColumns()[0])
            ->get()
            ->map(fn (object $row): array => $table->morphColumn() === null ? (array) $row : collect((array) $row)->except('id')->all())
            ->all()])
        ->all();
}

describe('round trip', function (): void {
    test('an import restores every row and file, and new records get free ids', function (): void {
        setting()->setMany(['app_name' => 'Old site']);
        Storage::disk('public')->put('settings/logo.png', 'logo');
        Setting::query()->updateOrCreate(['key' => SettingKeyEnum::AppLogo->value], ['type' => InputValueTypeEnum::File, 'value' => 'settings/logo.png']);
        $parentFolder = MediaFolder::factory()->create(['name' => 'Parent']);
        $folder = MediaFolder::factory()->create(['name' => 'Child', 'parent_id' => $parentFolder->id]);
        // The parent has the higher id, so the order of the ids is not enough.
        $child = Page::factory()->create();
        $child->update(['parent_id' => Page::factory()->create()->id]);
        $image = storedMedia('public-image', MediaVisibilityEnum::Public, ['folder_id' => $folder->id]);
        storedMedia('private-image', MediaVisibilityEnum::Private, ['deleted_at' => now()]);
        $post = Post::factory()->withTranslation('en', ['title' => 'First post'])->create(['author_id' => $this->admin->id]);
        $post->categories()->attach(Category::factory()->create());
        DB::table('mediables')->insert(['media_id' => $image->id, 'mediable_type' => 'post', 'mediable_id' => $post->id, 'collection' => 'cover', 'position' => 0]);
        $expected = allRows();
        $zip = exportZip();

        // The other server has its own content.
        Page::query()->delete();
        Post::query()->delete();
        Post::factory()->withTranslation('en')->create();
        $other = storedMedia('other', MediaVisibilityEnum::Public);
        setting()->setMany(['app_name' => 'New site']);
        Storage::disk('public')->delete(['settings/logo.png', 'media/public-image.png']);
        importZip($zip);

        expect(allRows())->toEqual($expected)
            ->and(setting(SettingKeyEnum::AppName))->toBe('Old site')
            ->and(Storage::disk('public')->get('settings/logo.png'))->toBe('logo')
            ->and(Storage::disk('public')->get('media/public-image.png'))->toBe('file public-image')
            ->and(Storage::disk('public')->exists('media/public-image-thumbnail.png'))->toBeTrue()
            ->and(Storage::disk('local')->get('media/private-image.png'))->toBe('file private-image')
            ->and(Storage::disk('public')->exists($other->path))->toBeFalse()
            ->and(Page::factory()->create()->id)->toBeGreaterThan(max(array_column($expected['pages'], 'id')))
            ->and(Post::factory()->withTranslation('en')->create()->id)->toBeGreaterThan($post->id);
    });

    test('authors are matched by email, and the other posts go to the user who imports', function (): void {
        $known = User::factory()->create(['email' => 'Known@example.com']);
        $unknown = User::factory()->create();
        $knownPost = Post::factory()->withTranslation('en')->create(['author_id' => $known->id]);
        $unknownPost = Post::factory()->withTranslation('en')->create(['author_id' => $unknown->id]);
        $noAuthorPost = Post::factory()->withTranslation('en')->create();
        $media = storedMedia('image', MediaVisibilityEnum::Public, ['uploaded_by' => $unknown->id]);
        DB::table('post_revisions')->insert(['post_id' => $knownPost->id, 'user_id' => $known->id, 'snapshot' => json_encode(['author_id' => $known->id, 'code' => null, 'translations' => (object) []]), 'created_at' => now()]);
        $zip = exportZip();

        $known->delete();
        $unknown->delete();
        $known = User::factory()->create(['email' => 'known@example.com']);
        importZip($zip, $this->admin);

        $revision = DB::table('post_revisions')->where('post_id', $knownPost->id)->sole();
        expect($knownPost->refresh()->author_id)->toBe($known->id)
            ->and($unknownPost->refresh()->author_id)->toBe($this->admin->id)
            ->and($noAuthorPost->refresh()->author_id)->toBeNull()
            ->and($media->refresh()->uploaded_by)->toBeNull()
            ->and($revision->user_id)->toBe($known->id)
            ->and(json_decode($revision->snapshot))->toEqual((object) ['author_id' => $known->id, 'code' => null, 'translations' => (object) []]);
    });

    test('users keep their account, bio and an avatar that is also in the zip', function (): void {
        $avatar = storedMedia('avatar', MediaVisibilityEnum::Public);
        $zip = exportZip();

        $lost = storedMedia('lost', MediaVisibilityEnum::Public);
        $other = User::factory()->create();
        $this->admin->syncTranslations(['en' => ['bio' => 'My bio']]);
        foreach ([[$avatar, $this->admin], [$lost, $other]] as [$media, $user]) {
            DB::table('mediables')->insert(['media_id' => $media->id, 'mediable_type' => 'user', 'mediable_id' => $user->id, 'collection' => 'avatar', 'position' => 0]);
        }
        importZip($zip);

        expect(User::query()->count())->toBe(2)
            ->and(DB::table('model_translations')->where('translatable_type', 'user')->sole()->value)->toBe('My bio')
            ->and(DB::table('mediables')->where('mediable_type', 'user')->sole())
            ->toMatchArray(['media_id' => $avatar->id, 'mediable_id' => $this->admin->id]);
    });

    test('links to the old address point to the new one', function (): void {
        $post = Post::factory()->withTranslation('en', ['body' => '<img src="https://old.example/media/1"> https://old.example.com https://old.example.'])->create();
        $zip = exportZip();
        config(['app.url' => 'https://new.example/']);
        importZip($zip);

        expect(DB::table('model_translations')->where(['translatable_type' => 'post', 'translatable_id' => $post->id, 'field' => 'body'])->value('value'))
            ->toBe('<img src="https://new.example/media/1"> https://old.example.com https://new.example.');
    });

    test('roles are added or updated by name, and the Admin role does not change', function (): void {
        Role::findOrCreate('Editor')->syncPermissions(['blog.index', 'blog.store']);
        $zip = exportZip();

        Role::findByName('Editor')->syncPermissions(['pages.index']);
        Role::findOrCreate('Local')->syncPermissions(['pages.index']);
        $adminPermissions = Role::findByName('Admin')->permissions()->count();
        importZip($zip);

        expect(Role::findByName('Editor')->permissions()->pluck('name')->sort()->values()->all())->toBe(['blog.index', 'blog.store'])
            ->and(Role::findByName('Local')->permissions()->count())->toBe(1)
            ->and(Role::findByName('Admin')->permissions()->count())->toBe($adminPermissions);
    });
});

test('the zip holds JSON files, and no password or email of a user without content', function (): void {
    $author = User::factory()->create(['email' => 'author@example.com']);
    Post::factory()->withTranslation('en')->create(['author_id' => $author->id]);
    $zip = new ZipArchive;
    $zip->open(exportZip());

    foreach (range(0, $zip->numFiles - 1) as $index) {
        expect(json_decode((string) $zip->getFromIndex($index)))->not->toBeNull()
            ->and($zip->getFromIndex($index))->not->toContain($this->admin->email)->not->toContain($author->password);
    }

    expect(json_decode((string) $zip->getFromName('users.json'), true))->toBe([['id' => $author->id, 'email' => 'author@example.com']]);
});

test('each content table of the database is in the export', function (): void {
    $notContent = [
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations', 'password_reset_tokens', 'sessions',
        'users', 'permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions',
        'telescope_entries', 'telescope_entries_tags', 'telescope_monitoring', 'blog_import_dumps',
        'push_subscriptions', 'notification_subscribers', 'notification_messages', 'notification_deliveries',
    ];
    $tables = array_column(Schema::getTables(schema: 'public'), 'name');

    expect(array_values(array_diff($tables, $notContent)))->toEqualCanonicalizing(array_column(TransferTableEnum::cases(), 'value'));
});

describe('a failed import', function (): void {
    test('changes no row and no file', function (): void {
        Page::factory()->create();
        storedMedia('image', MediaVisibilityEnum::Public);
        $new = storedMedia('new', MediaVisibilityEnum::Public);
        $zip = exportZip();
        // The last table points to a file that does not exist, so the transaction fails at its end.
        DB::table('seo_meta')->delete();
        changeEntry($zip, 'data/pages.json', fn (string $json): string => str_replace('"status":"published"', '"status":null', $json));

        $new->forceDelete();
        Storage::disk('public')->delete('media/new.png');
        Storage::disk('public')->put('media/image.png', 'changed here');
        $before = allRows();

        expect(importError($zip))->toBe(TransferErrorEnum::Unexpected)
            ->and(allRows())->toEqual($before)
            ->and(Storage::disk('public')->exists('media/new.png'))->toBeFalse()
            ->and(Storage::disk('public')->get('media/image.png'))->toBe('changed here')
            ->and(app(TransferServiceContract::class)->state())->toMatchArray(['status' => 'failed', 'error' => 'unexpected', 'is_active' => false]);
    });

    test('is refused before it changes anything', function (string $entry, Closure $change, TransferErrorEnum $error): void {
        storedMedia('image', MediaVisibilityEnum::Public);
        setting()->setMany(['backend_path' => 'admin']);
        $zip = exportZip();
        changeEntry($zip, $entry, $change);
        $before = allRows();

        expect(importError($zip))->toBe($error)->and(allRows())->toEqual($before);
    })->with([
        'other migrations' => ['manifest.json', fn (string $json): string => str_replace('create_pages_table', 'create_books_table', $json), TransferErrorEnum::MigrationsDiffer],
        'other format' => ['manifest.json', fn (string $json): string => str_replace('"format": 1', '"format": 99', $json), TransferErrorEnum::UnsupportedFormat],
        'no manifest' => ['manifest.json', fn (): string => '', TransferErrorEnum::InvalidZip],
        'path outside the folder' => ['data/media.json', fn (string $json): string => str_replace('"path":"media/image.png"', '"path":"media/../../image.png"', $json), TransferErrorEnum::UnsafeFile],
        'script' => ['data/media.json', fn (string $json): string => str_replace('"path":"media/image.png"', '"path":"media/image.php"', $json), TransferErrorEnum::UnsafeFile],
        'broken JSON' => ['data/media.json', fn (string $json): string => substr($json, 0, 40), TransferErrorEnum::InvalidData],
        'missing rows' => ['data/media.json', fn (): string => "[\n]\n", TransferErrorEnum::InvalidData],
        'other column' => ['data/media.json', fn (string $json): string => str_replace('"checksum"', '"hash"', $json), TransferErrorEnum::InvalidData],
        'backend path that closes the panel' => ['data/settings.json', fn (string $json): string => str_replace('"value":"admin"', '"value":"storage"', $json), TransferErrorEnum::InvalidData],
    ]);

    test('a file that is not a zip is refused', function (): void {
        File::put($this->folder.'/text.zip', 'text');

        expect(importError($this->folder.'/text.zip'))->toBe(TransferErrorEnum::InvalidZip);
    });

    test('a worker that dies leaves the site as the database says', function (string $status, string $image, string $event, string $result): void {
        Storage::disk('public')->put('media/image.png', 'new');
        $folder = $this->folder.'/transfer';
        File::ensureDirectoryExists($folder.'/import');
        File::put($folder.'/import/backup', 'old');
        File::put($folder.'/import/journal', json_encode(['disk' => 'public', 'path' => 'media/image.png', 'backup' => $folder.'/import/backup'])."\n");
        File::put($folder.'/import/transaction', '7');
        File::put($folder.'/run.json', json_encode(['id' => 'a', 'kind' => 'import', 'status' => 'running', 'step' => 'data', 'current' => 1, 'total' => 2, 'summary' => null, 'error' => null, 'url' => null, 'is_active' => true, 'updated_at' => time()]));
        // The tests run in a transaction, so a real one cannot be committed here.
        $this->partialMock(TransferRepository::class, fn ($mock) => $mock->shouldReceive('transactionStatus')->with('7')->andReturn($status));

        $state = app(TransferServiceContract::class)->state();

        expect($state['status'])->toBe($result)
            ->and(Storage::disk('public')->get('media/image.png'))->toBe($image)
            ->and(ActivityLog::query()->where('event', 'like', 'cms_%')->pluck('event')->all())->toBe($event === '' ? [] : [$event])
            ->and(File::exists($folder.'/import/journal'))->toBe($result === 'running');
    })->with([
        'aborted' => ['aborted', 'old', 'cms_import_failed', 'failed'],
        'committed' => ['committed', 'new', 'cms_imported', 'completed'],
        'the database still works' => ['in progress', 'new', '', 'running'],
    ]);

    test('a later run removes the files of an import whose worker died', function (): void {
        $zip = exportZip();
        Storage::disk('public')->put('media/orphan.png', 'x');
        File::ensureDirectoryExists($this->folder.'/transfer/import');
        File::put($this->folder.'/transfer/import/journal', json_encode(['disk' => 'public', 'path' => 'media/orphan.png', 'backup' => null])."\n");
        importZip($zip);

        expect(Storage::disk('public')->exists('media/orphan.png'))->toBeFalse();
    });
});

describe('logs', function (): void {
    test('success and failure go to the activity log and the log channel, and success clears the caches', function (): void {
        $log = Log::spy();
        $log->shouldReceive('channel')->with('transfer')->andReturnSelf();
        $service = app(TransferServiceContract::class);

        foreach ([TransferKindEnum::Export, TransferKindEnum::Import] as $kind) {
            Cache::put('marker', 'old');
            $service->run($kind, $this->folder.'/a.zip', $this->admin);
            expect(Cache::has('marker'))->toBeFalse();
        }

        Cache::put('marker', 'old');
        expect(fn () => $service->run(TransferKindEnum::Import, $this->folder.'/none.zip', $this->admin))->toThrow(TransferException::class)
            ->and(fn () => $service->run(TransferKindEnum::Export, '/proc/none/a.zip', $this->admin))->toThrow(TransferException::class)
            ->and(Cache::has('marker'))->toBeTrue()
            ->and(ActivityLog::query()->where('event', 'like', 'cms_%')->orderBy('_id')->pluck('event')->all())
            ->toBe(['cms_exported', 'cms_imported', 'cms_import_failed', 'cms_export_failed'])
            ->and(ActivityLog::query()->where('event', 'cms_imported')->sole()->causer_id)->toBe($this->admin->id);

        $log->shouldHaveReceived('info')->twice();
        $log->shouldHaveReceived('error')->twice();
    });
});

describe('the page', function (): void {
    test('each action needs the Admin role and the permission', function (string $method, string $route): void {
        $user = User::factory()->create()->givePermissionTo(['transfer.export', 'transfer.import']);

        $this->json($method, route($route))->assertUnauthorized();
        $this->actingAs($user)->json($method, route($route))->assertForbidden();
    })->with([
        ['GET', 'transfer.index'],
        ['GET', 'transfer.state'],
        ['POST', 'transfer.export'],
        ['GET', 'transfer.download'],
        ['POST', 'transfer.upload'],
        ['POST', 'transfer.inspect'],
        ['POST', 'transfer.import'],
    ]);

    test('the run resolves to its policy', function (): void {
        expect(Gate::getPolicyFor(TransferRun::class))->toBeInstanceOf(TransferRunPolicy::class);
    });

    test('an export runs in a job, shows its progress and can be downloaded', function (): void {
        Event::fake([TransferProgressed::class]);
        $this->actingAs($this->admin)->getJson(route('transfer.download'))->assertNotFound();
        $this->postJson(route('transfer.export'))->assertAccepted();

        $this->getJson(route('transfer.state'))->assertJsonPath('run.status', 'completed')->assertJsonPath('run.kind', 'export');
        $steps = Event::dispatched(TransferProgressed::class)->map(fn (array $event) => $event[0]->run['step'])->filter()->unique()->values()->all();
        expect($steps)->toBe(['data', 'files', 'finishing']);

        $this->get(route('transfer.download'))->assertOk()->assertDownload();
        $this->get(route('transfer.index'))->assertInertia(fn ($page) => $page->component('settings/import-export')->has('latestExport.size'));

        $this->travel(5)->seconds();
        $this->postJson(route('transfer.export'))->assertAccepted();
        expect(File::files($this->folder.'/transfer/exports'))->toHaveCount(1);
    });

    test('only one run can wait or work, and an old job does not start', function (): void {
        Queue::fake();
        $first = $this->actingAs($this->admin)->postJson(route('transfer.export'))->assertAccepted()->json('run.id');
        $this->postJson(route('transfer.export'))->assertConflict()->assertJsonPath('error', 'busy');

        $this->travel(10)->minutes();
        $this->getJson(route('transfer.state'))->assertJsonPath('run.is_active', false);
        $this->postJson(route('transfer.export'))->assertAccepted();

        expect(fn () => app(TransferServiceContract::class)->run(TransferKindEnum::Export, $this->folder.'/a.zip', null, $first))
            ->toThrow(TransferException::class, 'busy');
    });

    test('a job that stopped without a result ends its run', function (): void {
        Queue::fake();
        $id = $this->actingAs($this->admin)->postJson(route('transfer.export'))->json('run.id');
        (new RunTransfer($id, TransferKindEnum::Export, 'x', $this->admin->id))->failed();

        $this->getJson(route('transfer.state'))->assertJsonPath('run.status', 'failed')->assertJsonPath('run.error', 'unexpected');
        expect(ActivityLog::query()->where('event', 'cms_export_failed')->count())->toBe(1);
    });

    test('a zip is uploaded in chunks, inspected and imported', function (): void {
        Page::factory()->create();
        setting()->setMany(['backend_path' => 'panel']);
        $zip = exportZip();
        setting()->setMany(['backend_path' => 'admin']);
        Page::query()->delete();
        $id = (string) Str::uuid();
        $offset = 0;
        $this->actingAs($this->admin);

        foreach (str_split((string) file_get_contents($zip), 3000) as $chunk) {
            $offset = $this->postJson(route('transfer.upload'), ['upload_id' => $id, 'offset' => $offset, 'chunk' => UploadedFile::fake()->createWithContent('chunk', $chunk)])
                ->assertOk()->json('received');
        }

        $this->postJson(route('transfer.inspect'), ['upload_id' => $id])->assertJsonPath('manifest.tables.pages', 1)->assertJsonPath('error', null);
        $this->postJson(route('transfer.import'), ['upload_id' => $id])->assertJsonValidationErrors('confirmed');
        $this->postJson(route('transfer.import'), ['upload_id' => $id, 'confirmed' => true])->assertAccepted();

        // The address of the panel is new.
        $this->getJson(route('transfer.state'))
            ->assertJsonPath('run.status', 'completed')
            ->assertJsonPath('run.url', '/panel/settings/import-export');
        expect(route('transfer.index', absolute: false))->toBe('/panel/settings/import-export')
            ->and(Page::query()->count())->toBe(1)
            ->and(File::allFiles($this->folder.'/uploads'))->toBeEmpty();
    });

    test('a zip that this server cannot import is deleted after the upload', function (): void {
        $id = (string) Str::uuid();
        $this->actingAs($this->admin)->postJson(route('transfer.upload'), ['upload_id' => $id, 'offset' => 0, 'chunk' => UploadedFile::fake()->createWithContent('chunk', 'text')])->assertOk();

        $this->postJson(route('transfer.inspect'), ['upload_id' => $id])->assertOk()->assertJsonPath('error', 'invalid_zip');
        expect(File::allFiles($this->folder.'/uploads'))->toBeEmpty()
            ->and(ActivityLog::query()->where('event', 'cms_import_failed')->sole()->causer_id)->toBe($this->admin->id);
    });
});

describe('commands', function (): void {
    test('an export and an import work without the page', function (): void {
        $post = Post::factory()->withTranslation('en')->create(['author_id' => User::factory()->create()->id]);
        $path = $this->folder.'/command.zip';

        $this->artisan('tagler:export', ['--path' => $path])->assertSuccessful();
        $this->artisan('tagler:export', ['--path' => $path])->expectsOutputToContain('exists already')->assertFailed();

        $post->author()->delete();
        Post::query()->delete();
        $question = 'The import deletes the current content of this CMS and replaces it. Continue?';
        $this->artisan('tagler:import', ['file' => $path])->expectsConfirmation($question, 'no')->assertFailed();
        expect(Post::query()->count())->toBe(0);

        $this->artisan('tagler:import', ['file' => $path, '--user' => 'nobody@example.com'])->assertFailed();
        $this->artisan('tagler:import', ['file' => $path, '--user' => $this->admin->email, '--force' => true])->assertSuccessful();
        expect(Post::query()->sole()->author_id)->toBe($this->admin->id);
    });

    test('an import of a wrong file fails with the reason', function (): void {
        $this->artisan('tagler:import', ['file' => $this->folder.'/none.zip', '--force' => true])
            ->expectsOutputToContain(TransferErrorEnum::InvalidZip->message())
            ->assertFailed();
    });
});
