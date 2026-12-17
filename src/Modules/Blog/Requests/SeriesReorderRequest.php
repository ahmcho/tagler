<?php

namespace Tagler\Modules\Blog\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SeriesReorderRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ];
    }
}
