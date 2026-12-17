<?php

namespace Tagler\Modules\Media\Requests;

class MediaBatchDownloadRequest extends MediaBatchRequest
{
    /**
     * @return list<string>
     */
    protected function requiredPermissions(): array
    {
        return ['media.index'];
    }
}
