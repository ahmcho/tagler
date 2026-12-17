<?php

namespace Tagler\Modules\Media\Requests;

class MediaBatchPurgeRequest extends MediaBatchRequest
{
    /**
     * @return list<string>
     */
    protected function requiredPermissions(): array
    {
        return ['media.purge'];
    }

    protected function allowsFolders(): bool
    {
        return false;
    }
}
