<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tagler\Modules\Media\Exceptions\ChunkOffsetException;
use Tagler\Modules\Media\Requests\ChunkUploadRequest;
use Tagler\Modules\Media\Services\ChunkedUploadService;

beforeEach(function (): void {
    $this->folder = sys_get_temp_dir().'/chunks-'.uniqid();
    config(['modules.media.chunked_upload.path' => $this->folder]);
    $this->uploads = app(ChunkedUploadService::class);
    $this->id = (string) Str::uuid();
});

afterEach(fn () => File::deleteDirectory($this->folder));

function chunk(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('chunk', $content);
}

test('chunks build one file for each feature and user', function (): void {
    expect($this->uploads->append('media', 1, $this->id, 0, chunk('abc')))->toBe(3)
        ->and($this->uploads->append('media', 1, $this->id, 3, chunk('de')))->toBe(5)
        ->and($this->uploads->append('media', 2, $this->id, 0, chunk('x')))->toBe(1)
        ->and(File::get($this->uploads->path('media', 1, $this->id)))->toBe('abcde');

    $this->uploads->delete('media', 1, $this->id);
    expect(File::exists($this->uploads->path('media', 1, $this->id)))->toBeFalse();
});

test('a repeated chunk or a gap changes nothing and tells the real size', function (int $offset): void {
    $this->uploads->append('media', 1, $this->id, 0, chunk('abc'));

    try {
        $this->uploads->append('media', 1, $this->id, $offset, chunk('abc'));
        $this->fail('The chunk was accepted.');
    } catch (ChunkOffsetException $exception) {
        expect($exception->render()->getStatusCode())->toBe(409)
            ->and($exception->render()->getData(true))->toBe(['received' => 3]);
    }

    expect(File::get($this->uploads->path('media', 1, $this->id)))->toBe('abc');
})->with([0, 5]);

test('the scope and the id cannot leave the folder', function (string $scope, string $id): void {
    $this->uploads->path($scope, 1, $id);
})->with([['../media', '11111111-1111-1111-1111-111111111111'], ['media', '../../../../../../../../../../../.env']])->throws(InvalidArgumentException::class);

test('the command deletes only the uploads that nobody continues', function (): void {
    $this->artisan('tagler:media:clear-uploads')->assertSuccessful();

    $new = (string) Str::uuid();
    $this->uploads->append('media', 1, $this->id, 0, chunk('abc'));
    $this->uploads->append('transfer', 2, $new, 0, chunk('abc'));
    touch($this->uploads->path('media', 1, $this->id), now()->subHours(25)->getTimestamp());
    touch($this->uploads->path('transfer', 2, $new), now()->subHours(2)->getTimestamp());

    $this->artisan('tagler:media:clear-uploads', ['--hours' => '0'])->assertFailed();
    $this->artisan('tagler:media:clear-uploads')->expectsOutputToContain('Deleted 1 unfinished upload(s)')->assertSuccessful();
    expect(File::exists($this->uploads->path('media', 1, $this->id)))->toBeFalse()
        ->and(File::exists($this->uploads->path('transfer', 2, $new)))->toBeTrue();

    $this->artisan('tagler:media:clear-uploads', ['--hours' => '1'])->assertSuccessful();
    expect(File::exists($this->uploads->path('transfer', 2, $new)))->toBeFalse();
});

test('the scheduler clears the uploads every hour', function (): void {
    $event = collect(app(Schedule::class)->events())->sole(fn ($event): bool => str_contains((string) $event->command, 'tagler:media:clear-uploads'));

    expect($event->expression)->toBe('0 * * * *');
});

test('a request cannot make the file larger than the limit of the feature', function (): void {
    $request = new class extends ChunkUploadRequest
    {
        protected function maxBytes(): int
        {
            return 5;
        }
    };
    $passes = function (int $offset) use ($request): bool {
        $data = ['upload_id' => $this->id, 'offset' => $offset, 'chunk' => chunk('abc')];

        return Validator::make($data, $request->merge($data)->rules())->passes();
    };

    expect($passes(2))->toBeTrue()->and($passes(3))->toBeFalse();
});
