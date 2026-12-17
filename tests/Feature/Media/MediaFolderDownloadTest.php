<?php

use App\Models\User;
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
 * Reads the streamed zip into a map of entry name to contents. Directories map to null.
 *
 * @return array<string, string|null>
 */
function folderZipEntries(TestResponse $response): array
{
    $path = tempnam(sys_get_temp_dir(), 'folder-zip');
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

test('a folder downloads as a zip with its subfolders, empty folders and files', function (): void {
    $products = MediaFolder::factory()->create(['name' => 'Products']);
    $shoes = MediaFolder::factory()->create(['name' => 'Shoes', 'parent_id' => $products->id]);
    MediaFolder::factory()->create(['name' => 'Empty', 'parent_id' => $products->id]);

    $hero = Media::factory()->create(['folder_id' => $products->id, 'original_name' => 'hero.jpg']);
    $red = Media::factory()->create(['folder_id' => $shoes->id, 'original_name' => 'red.jpg']);
    Storage::disk('local')->put($hero->path, 'hero-bytes');
    Storage::disk('local')->put($red->path, 'red-bytes');

    $response = $this->actingAs($this->admin)->get(route('media.folders.download', $products));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/zip')
        ->assertDownload('Products.zip');

    $entries = folderZipEntries($response);

    expect(array_keys($entries))->toEqualCanonicalizing([
        'Products/',
        'Products/Shoes/',
        'Products/Shoes/red.jpg',
        'Products/Empty/',
        'Products/hero.jpg',
    ])
        ->and($entries['Products/hero.jpg'])->toBe('hero-bytes')
        ->and($entries['Products/Shoes/red.jpg'])->toBe('red-bytes');
});

test('trashed files are left out of a folder download', function (): void {
    $folder = MediaFolder::factory()->create(['name' => 'Blog']);
    $live = Media::factory()->create(['folder_id' => $folder->id, 'original_name' => 'live.jpg']);
    $gone = Media::factory()->create(['folder_id' => $folder->id, 'original_name' => 'gone.jpg']);
    Storage::disk('local')->put($live->path, 'live');
    Storage::disk('local')->put($gone->path, 'gone');
    $gone->delete();

    $response = $this->actingAs($this->admin)->get(route('media.folders.download', $folder));

    expect(array_keys(folderZipEntries($response)))->toEqualCanonicalizing(['Blog/', 'Blog/live.jpg']);
});

test('duplicate names in one folder get a numbered suffix instead of overwriting', function (): void {
    $folder = MediaFolder::factory()->create(['name' => 'Covers']);
    $first = Media::factory()->create(['folder_id' => $folder->id, 'original_name' => 'cover.jpg']);
    $second = Media::factory()->create(['folder_id' => $folder->id, 'original_name' => 'cover.jpg']);
    Storage::disk('local')->put($first->path, 'first');
    Storage::disk('local')->put($second->path, 'second');

    $response = $this->actingAs($this->admin)->get(route('media.folders.download', $folder));

    expect(array_keys(folderZipEntries($response)))->toEqualCanonicalizing([
        'Covers/',
        'Covers/cover.jpg',
        'Covers/cover (2).jpg',
    ]);
});

test('a user without the media library permission cannot download a folder', function (): void {
    $folder = MediaFolder::factory()->create(['name' => 'Private']);

    $this->actingAs(User::factory()->create())
        ->get(route('media.folders.download', $folder))
        ->assertForbidden();
});
