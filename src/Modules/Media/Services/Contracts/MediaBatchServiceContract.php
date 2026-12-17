<?php

namespace Tagler\Modules\Media\Services\Contracts;

use Symfony\Component\HttpFoundation\StreamedResponse;
use Tagler\Modules\Media\Support\Nodes\MediaBatchReport;

interface MediaBatchServiceContract
{
    /**
     * @param  list<string>  $uuids
     * @param  list<int>  $folderIds
     */
    public function download(array $uuids, array $folderIds): StreamedResponse;

    /**
     * @param  list<string>  $uuids
     * @param  list<int>  $folderIds
     */
    public function move(array $uuids, array $folderIds, ?int $folderId): MediaBatchReport;

    /**
     * @param  list<string>  $uuids
     * @param  list<int>  $folderIds
     */
    public function trash(array $uuids, array $folderIds): MediaBatchReport;

    /**
     * @param  list<string>  $uuids
     */
    public function restore(array $uuids): MediaBatchReport;

    /**
     * @param  list<string>  $uuids
     */
    public function purge(array $uuids): MediaBatchReport;
}
