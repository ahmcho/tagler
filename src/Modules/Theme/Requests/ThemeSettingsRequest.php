<?php

namespace Tagler\Modules\Theme\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ThemeSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The keys and values are checked against the theme's definitions in ThemeService, because the rules depend on the theme.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'values' => ['required', 'array'],
        ];
    }
}
