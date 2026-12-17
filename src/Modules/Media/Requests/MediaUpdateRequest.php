<?php

namespace Tagler\Modules\Media\Requests;

use Tagler\Crud\Requests\AppFormRequest;

class MediaUpdateRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'link_ttl_minutes' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
        ];
    }
}
