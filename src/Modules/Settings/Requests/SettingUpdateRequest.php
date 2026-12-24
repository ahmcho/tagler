<?php

namespace Tagler\Modules\Settings\Requests;

use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

class SettingUpdateRequest extends AppFormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $rules = ['settings' => ['required', 'array']];

        foreach (SettingKeyEnum::editable() as $key) {
            $rules['settings.'.$key->value] = $key->rules();
        }

        return $rules;
    }

    /**
     * Error messages name each setting by its label, not by its `settings.key` path.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (SettingKeyEnum::editable() as $key) {
            $attributes['settings.'.$key->value] = $key->label();
        }

        return $attributes;
    }
}
