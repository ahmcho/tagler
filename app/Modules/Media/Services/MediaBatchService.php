<?php

namespace App\Modules\Media\Services;

use App\Modules\Media\Exceptions\MediaInUseException;
use App\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use App\Modules\Media\Services\Contracts\MediaBatchServiceContract;
use App\Modules\Media\Services\Contracts\MediaServiceContract;
use App\Modules\Media\Support\Nodes\MediaBatchReport;
use App\Modules\Media\Support\Nodes\MediaNodeFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaBatchService implements MediaBatchServiceContract
{
    public function __construct(
        private readonly MediaNodeFactory $nodes,
        private readonly MediaZipService $zip,
        private readonly MediaRepositoryContract $files,
        private readonly MediaServiceContract $fileService,
    ) {}

    public function download(array $uuids, array $folderIds): StreamedResponse
    {
        return $this->zip->stream($this->nodes->build($uuids, $folderIds));
    }

    public function move(array $uuids, array $folderIds, ?int $folderId): MediaBatchReport
    {
        $report = new MediaBatchReport;

        foreach ($this->nodes->build($uuids, $folderIds) as $node) {
            $node->move($folderId, $report);
        }

        return $report;
    }

    public function trash(array $uuids, array $folderIds): MediaBatchReport
    {
        $report = new MediaBatchReport;

        foreach ($this->nodes->build($uuids, $folderIds) as $node) {
            $node->trash($report);
        }

        return $report;
    }

    public function restore(array $uuids): MediaBatchReport
    {
        $report = new MediaBatchReport;

        foreach ($this->files->findManyByUuids($uuids, onlyTrashed: true) as $file) {
            $this->fileService->restore($file);

            $report->done();
        }

        return $report;
    }

    public function purge(array $uuids): MediaBatchReport
    {
        $report = new MediaBatchReport;

        foreach ($this->files->findManyByUuids($uuids, onlyTrashed: true) as $file) {
            try {
                $this->fileService->purge($file, force: false);

                $report->done();
            } catch (MediaInUseException $exception) {
                $report->skip('file', $file->uuid, $file->original_name, $exception->getMessage());
            }
        }

        return $report;
    }
}
