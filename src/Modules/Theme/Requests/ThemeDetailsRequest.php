<?php

namespace Tagler\Modules\Theme\Requests;

use Tagler\Crud\Requests\AppFormRequest;

/**
 * The name and description of a theme. The slug and the settings schema change only through an import.
 */
class ThemeDetailsRequest extends AppFormRequest
{
    protected int $scenario = self::SCENARIO_UPDATE;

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
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
