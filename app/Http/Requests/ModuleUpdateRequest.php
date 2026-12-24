<?php

namespace App\Http\Requests;

use Tagler\Crud\Requests\AppFormRequest;

class ModuleUpdateRequest extends AppFormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return ['enabled' => ['required', 'boolean']];
    }
}
