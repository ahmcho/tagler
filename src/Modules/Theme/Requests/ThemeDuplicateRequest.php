<?php

namespace Tagler\Modules\Theme\Requests;

use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Theme\Support\ThemePackageReader;

/**
 * The slug and name of a theme copy.
 */
class ThemeDuplicateRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'regex:/^[a-z][a-z0-9-]{1,39}$/', Rule::notIn(ThemePackageReader::RESERVED_SLUGS), Rule::unique('themes', 'slug')],
            'name' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'slug' => __('translations.themes.slug'),
            'name' => __('translations.common.name'),
        ];
    }
}
