<?php

namespace App\Modules\Auth\Requests;

use App\Modules\Auth\Concerns\ProfileValidationRules;
use App\Modules\Meta\Rules\SocialImageRule;
use App\Modules\Pages\Enums\LocaleEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    public const int BIO_MAX_LENGTH = 500;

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
            'bio.*' => ['nullable', 'string', 'max:'.self::BIO_MAX_LENGTH],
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
