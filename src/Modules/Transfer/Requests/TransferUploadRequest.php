<?php

namespace Tagler\Modules\Transfer\Requests;

use Tagler\Modules\Media\Requests\ChunkUploadRequest;

class TransferUploadRequest extends ChunkUploadRequest
{
    protected function maxBytes(): int
    {
        return config('modules.transfer.max_upload_megabytes') * 1024 * 1024;
    }
}
