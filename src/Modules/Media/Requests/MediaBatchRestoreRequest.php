<?php

namespace Tagler\Modules\Media\Requests;

class MediaBatchRestoreRequest extends MediaBatchRequest
{
    /**
     * @return list<string>
     */
    protected function requiredPermissions(): array
    {
        return ['media.destroy'];
    }

    protected function allowsFolders(): bool
    {
        return false;
    }
}
