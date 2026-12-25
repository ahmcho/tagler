<?php

namespace Tagler\Modules\Blog\Support\Import;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Repositories\Contracts\BlogImportDumpRepositoryContract;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServerContract;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\MediaStorageService;

/**
 * The temporary folder of a run, with the list of files it added to the media library and the name of the dump it
 * loads. Both are on the disk, so a later process can clean up after a worker that was stopped.
 */
class BlogImportFiles
{
    public function __construct(
        private readonly MediaRepositoryContract $media,
        private readonly MediaStorageService $storage,
        private readonly BlogImportDumpRepositoryContract $dumps,
        private readonly BlogDumpServerContract $server,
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
     * Call this before the load creates anything on the server.
     */
    public function rememberDump(string $runId, BlogImportSourceEnum $source, string $name): void
    {
        File::put($this->folder($runId).'/new-dump', json_encode(['source' => $source->value, 'name' => $name], JSON_THROW_ON_ERROR));
    }

    /**
     * Deletes the temporary folder, each new file without a media row and a new dump without a record. After a rollback
     * no new file has a row. After a commit all of them have one, so this is safe in both cases.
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

        $this->dropUnusedDump($folder.'/new-dump');
        File::deleteDirectory($folder);
    }

    private function dropUnusedDump(string $path): void
    {
        if (! is_file($path)) {
            return;
        }

        /** @var array{source: string, name: string} $dump */
        $dump = json_decode(File::get($path), true);

        if ($this->dumps->findByDatabase($dump['name']) !== null) {
            return;
        }

        try {
            $this->server->drop(BlogImportSourceEnum::from($dump['source']), $dump['name']);
        } catch (BlogImportException) {
            Log::channel('blog')->error('Blog import: an unused database stays on the server for dumps.', ['database' => $dump['name']]);
        }
    }
}
