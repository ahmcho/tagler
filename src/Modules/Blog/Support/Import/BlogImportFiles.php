<?php

namespace Tagler\Modules\Blog\Support\Import;

use Illuminate\Support\Facades\File;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\MediaStorageService;

/**
 * The temporary folder of a run and the list of files it added to the media library. The list is on the disk, so a
 * later process can clean up after a worker that was stopped.
 */
class BlogImportFiles
{
    public function __construct(
        private readonly MediaRepositoryContract $media,
        private readonly MediaStorageService $storage,
    ) {}

    public function folder(string $runId): string
    {
        $folder = config('modules.blog.import.temporary_path').'/'.$runId;
        File::ensureDirectoryExists($folder);

        return $folder;
    }

    public function remember(string $runId, Media $media): void
    {
        File::append($this->folder($runId).'/new-files', json_encode(['uuid' => $media->uuid, 'disk' => $media->disk, 'path' => $media->path])."\n");
    }

    /**
     * Deletes the temporary folder and each new file without a media row. After a rollback no new file has a row.
     * After a commit all of them have one, so this is safe in both cases.
     */
    public function cleanUp(string $runId): void
    {
        $folder = $this->folder($runId);
        $list = $folder.'/new-files';

        foreach (is_file($list) ? array_filter(explode("\n", File::get($list))) : [] as $line) {
            /** @var array{uuid: string, disk: string, path: string} $file */
            $file = json_decode($line, true);

            if ($this->media->findByUuid($file['uuid']) === null) {
                $this->storage->delete($file['disk'], $file['path']);
            }
        }

        File::deleteDirectory($folder);
    }
}
