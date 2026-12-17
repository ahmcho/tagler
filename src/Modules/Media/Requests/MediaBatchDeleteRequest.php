<?php

namespace Tagler\Modules\Media\Requests;

class MediaBatchDeleteRequest extends MediaBatchRequest
{
    /**
     * Trashing a folder also trashes the files inside it, so both permissions are needed.
     *
     * @return list<string>
     */
    protected function requiredPermissions(): array
    {
        return array_filter([
            'media.destroy',
            $this->filled('folders') ? 'media.folders' : null,
        ]);
    }
}
