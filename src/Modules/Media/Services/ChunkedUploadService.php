<?php

namespace Tagler\Modules\Media\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;
use Tagler\Modules\Media\Exceptions\ChunkOffsetException;

/**
 * Builds a large file from small requests, because the web server refuses a large one. It knows nothing about the
 * file: each feature has its own route, permission and size limit, and validates the finished file. `$scope` keeps
 * the uploads of the features apart. The browser part is `resources/js/utils/upload-in-chunks.ts`.
 */
class ChunkedUploadService
{
    /**
     * Adds a chunk at the end of the upload and returns the new size.
     *
     * @throws ChunkOffsetException when the chunk does not start where the file ends, for example after a repeated request
     */
    public function append(string $scope, int $userId, string $uploadId, int $offset, UploadedFile $chunk): int
    {
        $path = $this->path($scope, $userId, $uploadId);
        File::ensureDirectoryExists(dirname($path));

        $target = fopen($path, 'c+b');
        $source = fopen($chunk->getRealPath(), 'rb');

        if ($target === false || $source === false) {
            throw new RuntimeException('Could not open the upload.');
        }

        try {
            flock($target, LOCK_EX);
            $size = max(0, (int) (fstat($target)['size'] ?? 0));

            if ($size !== $offset) {
                throw new ChunkOffsetException($size);
            }

            fseek($target, $size);

            if (stream_copy_to_stream($source, $target) !== $chunk->getSize()) {
                ftruncate($target, $size);

                throw new RuntimeException('Could not save the chunk.');
            }

            return $size + (int) $chunk->getSize();
        } finally {
            fclose($source);
            fclose($target);
        }
    }

    /**
     * The file on the server. It exists only after the first chunk.
     */
    public function path(string $scope, int $userId, string $uploadId): string
    {
        // Both values become part of a path.
        if (preg_match('/^[a-z-]+$/', $scope) !== 1 || preg_match('/^[a-f0-9-]{36}$/', $uploadId) !== 1) {
            throw new InvalidArgumentException('Invalid upload scope or id.');
        }

        return config('modules.media.chunked_upload.path')."/{$scope}/{$userId}/{$uploadId}";
    }

    public function delete(string $scope, int $userId, string $uploadId): void
    {
        File::delete($this->path($scope, $userId, $uploadId));
    }

    /**
     * Deletes the uploads of all features that got no chunk for some hours.
     *
     * @return array{files: int, bytes: int}
     */
    public function deleteStale(int $hours): array
    {
        $folder = config('modules.media.chunked_upload.path');
        $limit = now()->subHours($hours)->getTimestamp();
        $deleted = ['files' => 0, 'bytes' => 0];

        foreach (File::isDirectory($folder) ? File::allFiles($folder) : [] as $file) {
            $size = $file->getSize();

            if ($file->getMTime() < $limit && File::delete($file->getPathname())) {
                $deleted['files']++;
                $deleted['bytes'] += $size;
            }
        }

        return $deleted;
    }
}
