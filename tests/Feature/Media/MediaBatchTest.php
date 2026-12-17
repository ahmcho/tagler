<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Models\MediaFolder;

beforeEach(function (): void {
    Storage::fake('local');
    (new RolesAndPermissionsSeeder)->run();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

/**
 * Marks a file as used by a page, so trashing or purging it needs force.
 */
function batchAttachTo(Media $file): void
{
    DB::table('mediables')->insert([
        'media_id' => $file->getKey(),
        'mediable_type' => 'pages',
        'mediable_id' => 1,
        'collection' => 'images',
        'position' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

/**
 * @return array<string, string|null>
 */
function batchZipEntries(TestResponse $response): array
{
    $path = tempnam(sys_get_temp_dir(), 'batch-zip');
    file_put_contents($path, $response->streamedContent());

    $zip = new ZipArchive;
    $zip->open($path);

    $entries = [];

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = $zip->getNameIndex($index);
        $entries[$name] = str_ends_with($name, '/') ? null : $zip->getFromIndex($index);
    }

    $zip->close();
    unlink($path);

    return $entries;
}

test('a mixed selection downloads once per item, even when a selected file sits in a selected folder', function (): void {
    $folder = MediaFolder::factory()->create(['name' => 'Team']);
    $inside = Media::factory()->create(['folder_id' => $folder->id, 'original_name' => 'inside.jpg']);
    $loose = Media::factory()->create(['folder_id' => null, 'original_name' => 'loose.pdf']);
    Storage::disk('local')->put($inside->path, 'inside');
    Storage::disk('local')->put($loose->path, 'loose');

    $response = $this->actingAs($this->admin)->get(route('media.batch.download', [
        'files' => [$inside->uuid, $loose->uuid],
        'folders' => [$folder->id],
    ]));

    $response->assertOk()->assertHeaderMissing('Content-Length');

    expect(array_keys(batchZipEntries($response)))->toEqualCanonicalizing([
        'Team/',
        'Team/inside.jpg',
        'loose.pdf',
    ]);
});

test('moving a selection moves files and folders, and skips a folder moved into its own child', function (): void {
    $target = MediaFolder::factory()->create(['name' => 'Target']);
    $parent = MediaFolder::factory()->create(['name' => 'Parent']);
    $child = MediaFolder::factory()->create(['name' => 'Child', 'parent_id' => $parent->id]);
    $loose = Media::factory()->create(['folder_id' => null]);

    $response = $this->actingAs($this->admin)->postJson(route('media.batch.move'), [
        'files' => [$loose->uuid],
        'folders' => [$parent->id],
        'folder_id' => $child->id,
    ]);

    $response->assertOk()
        ->assertJsonPath('done', 1)
        ->assertJsonCount(1, 'skipped')
        ->assertJsonPath('skipped.0.type', 'folder')
        ->assertJsonPath('skipped.0.id', (string) $parent->id);

    expect($loose->refresh()->folder_id)->toBe($child->id)
        ->and($parent->refresh()->parent_id)->toBeNull();

    $this->actingAs($this->admin)->postJson(route('media.batch.move'), [
        'folders' => [$parent->id],
        'folder_id' => $target->id,
    ])->assertOk()->assertJsonPath('done', 1);

    expect($parent->refresh()->parent_id)->toBe($target->id)
        ->and($child->refresh()->parent_id)->toBe($parent->id);
});

test('trashing a folder trashes its files and deletes it, keeping a file that is in use', function (): void {
    $folder = MediaFolder::factory()->create(['name' => 'Old']);
    $nested = MediaFolder::factory()->create(['name' => 'Nested', 'parent_id' => $folder->id]);
    $free = Media::factory()->create(['folder_id' => $nested->id]);
    $used = Media::factory()->create(['folder_id' => $folder->id, 'original_name' => 'used.jpg']);
    batchAttachTo($used);

    $response = $this->actingAs($this->admin)->postJson(route('media.batch.trash'), [
        'folders' => [$folder->id],
    ]);

    $response->assertOk()
        ->assertJsonPath('skipped.0.type', 'file')
        ->assertJsonPath('skipped.0.id', $used->uuid);

    expect(Media::withTrashed()->find($free->getKey())->trashed())->toBeTrue()
        ->and(MediaFolder::find($nested->getKey()))->toBeNull()
        ->and(MediaFolder::find($folder->getKey()))->not->toBeNull()
        ->and($used->refresh()->trashed())->toBeFalse();
});

test('trashed files can be restored and in-use files are not purged', function (): void {
    $trashed = Media::factory()->create();
    $trashed->delete();
    $used = Media::factory()->create();
    $used->delete();
    batchAttachTo($used);

    $this->actingAs($this->admin)->postJson(route('media.batch.restore'), [
        'files' => [$trashed->uuid],
    ])->assertOk()->assertJsonPath('done', 1);

    expect($trashed->refresh()->trashed())->toBeFalse();

    $this->actingAs($this->admin)->postJson(route('media.batch.purge'), [
        'files' => [$used->uuid],
    ])->assertOk()
        ->assertJsonPath('done', 0)
        ->assertJsonPath('skipped.0.id', $used->uuid);

    expect(Media::withTrashed()->find($used->getKey()))->not->toBeNull();
});

test('a user with only the library permission can download but cannot move or trash', function (): void {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('media.index');
    $file = Media::factory()->create();
    Storage::disk('local')->put($file->path, 'bytes');

    $this->actingAs($viewer)->get(route('media.batch.download', ['files' => [$file->uuid]]))->assertOk();

    $this->actingAs($viewer)->postJson(route('media.batch.move'), [
        'files' => [$file->uuid],
        'folder_id' => null,
    ])->assertForbidden();

    $this->actingAs($viewer)->postJson(route('media.batch.trash'), [
        'files' => [$file->uuid],
    ])->assertForbidden();
});

test('a batch needs at least one item, and folders are not accepted by restore', function (): void {
    $file = Media::factory()->create();
    $file->delete();

    $this->actingAs($this->admin)->postJson(route('media.batch.trash'), [])
        ->assertUnprocessable()->assertJsonValidationErrorFor('files');

    $this->actingAs($this->admin)->postJson(route('media.batch.restore'), [
        'files' => [$file->uuid],
        'folders' => [MediaFolder::factory()->create()->id],
    ])->assertUnprocessable()->assertJsonValidationErrorFor('folders');
});
