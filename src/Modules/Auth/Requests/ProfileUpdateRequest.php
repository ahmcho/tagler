<?php

namespace Tagler\Modules\Auth\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Tagler\Modules\Auth\Concerns\ProfileValidationRules;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()?->id),
            'avatar' => ['nullable', 'string', new SocialImageRule],
            'bio' => ['nullable', 'array:'.implode(',', LocaleEnum::codes())],
            'bio.*' => ['nullable', 'string', 'max:'.config('modules.auth.bio_max_length')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['avatar' => __('translations.settings.avatar')];

        foreach (LocaleEnum::cases() as $locale) {
            $attributes["bio.{$locale->value}"] = __('translations.settings.bio').' ('.$locale->label().')';
        }

        return $attributes;
    }
}
