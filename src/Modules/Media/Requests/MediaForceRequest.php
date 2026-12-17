<?php

namespace Tagler\Modules\Media\Requests;

use Tagler\Crud\Requests\AppFormRequest;

class MediaForceRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'force' => ['nullable', 'boolean'],
        ];
    }
}
