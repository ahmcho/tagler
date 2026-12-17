<?php

namespace Tagler\Modules\Media\Requests;

use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;

class MediaVisibilityRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'visibility' => ['required', Rule::enum(MediaVisibilityEnum::class)],
        ];
    }
}
