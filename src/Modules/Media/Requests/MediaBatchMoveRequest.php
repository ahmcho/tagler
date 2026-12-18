<?php

namespace Tagler\Modules\Media\Requests;

class MediaBatchMoveRequest extends MediaBatchRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
        ];
    }

    /**
     * @return list<string>
     */
    protected function requiredPermissions(): array
    {
        return array_values(array_filter([
            $this->filled('files') ? 'media.update' : null,
            $this->filled('folders') ? 'media.folders' : null,
        ]));
    }
}
