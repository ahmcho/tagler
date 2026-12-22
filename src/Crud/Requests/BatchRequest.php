<?php

namespace Tagler\Crud\Requests;

/**
 * The checked rows of a list. An action that needs more input extends this class and adds its rules. Ids are not
 * looked up here, so a row that someone else deleted does not block the rest of the batch.
 */
class BatchRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }
}
