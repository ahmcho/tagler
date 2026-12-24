<?php

namespace App\Http\Requests;

use App\Contracts\SetupServiceContract;
use App\Enums\ModuleEnum;
use Closure;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Auth\Concerns\PasswordValidationRules;
use Tagler\Modules\Auth\Concerns\ProfileValidationRules;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

class SetupRequest extends AppFormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $toggleable = array_column(ModuleEnum::toggleable(), 'value');

        $rules = [
            'token' => ['required', 'string', $this->validateToken(...)],
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'settings' => ['required', 'array'],
            'modules' => ['present', 'array:'.implode(',', $toggleable)],
            'modules.*' => ['required', 'boolean'],
        ];

        foreach ($this->settingKeys() as $key) {
            $rules['settings.'.$key->value] = $key->rules();
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'token' => __('translations.setup.token'),
            'name' => __('translations.users.name'),
            'email' => __('translations.users.email'),
            'password' => __('translations.users.password'),
        ];

        foreach ($this->settingKeys() as $key) {
            $attributes['settings.'.$key->value] = $key->label();
        }

        return $attributes;
    }

    private function validateToken(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! hash_equals(app(SetupServiceContract::class)->token(), trim($value))) {
            $fail(__('translations.setup.token_invalid'));
        }
    }

    /**
     * @return array<int, SettingKeyEnum>
     */
    private function settingKeys(): array
    {
        return array_filter(SettingKeyEnum::editable(), fn (SettingKeyEnum $key): bool => $key->tab() === 'general');
    }
}
