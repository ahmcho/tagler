<?php

namespace App\Modules\Media\Services\Contracts;

use App\Modules\Media\Support\Nodes\MediaBatchReport;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
