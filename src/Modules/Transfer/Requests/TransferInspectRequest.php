<?php

namespace Tagler\Modules\Transfer\Requests;

use Tagler\Crud\Requests\AppFormRequest;

class TransferInspectRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['upload_id' => ['required', 'uuid']];
    }
}
