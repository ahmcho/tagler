<?php

namespace App\Modules\Auth\Requests;

use App\Modules\Pages\Enums\LocaleEnum;
use Crud\Requests\AppFormRequest;
use Illuminate\Validation\Rule;

class LocaleUpdateRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::enum(LocaleEnum::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'locale' => __('translations.settings.locale'),
        ];
    }
}
