<?php

namespace Tagler\Modules\Theme\Requests;

use Tagler\Crud\Requests\AppFormRequest;

/**
 * A theme zip. `replace` confirms that a theme with the same slug may be replaced.
 */
class ThemeImportRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:zip', 'max:5120'],
            'replace' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => __('translations.themes.import_file'),
        ];
    }
}
