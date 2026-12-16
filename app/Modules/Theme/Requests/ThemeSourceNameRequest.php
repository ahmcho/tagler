<?php

namespace App\Modules\Theme\Requests;

use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Closure;
use Crud\Requests\AppFormRequest;

/**
 * The new name of a content block, for a rename or a duplicate. The name must be free in the theme.
 */
class ThemeSourceNameRequest extends AppFormRequest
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
            'new_name' => [
                'required',
                'string',
                'regex:/^[a-z0-9][a-z0-9-]{0,63}$/',
                'different:name',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $theme = app(ThemeServiceContract::class)->findOrFail((string) $this->route('slug'));

                    if ($theme->has(ThemeSourceTypeEnum::Content, (string) $value)) {
                        $fail(__('theme.errors.name_taken', ['name' => $value]));
                    }
                },
            ],
        ];
    }

    /**
     * `different:name` compares with the route's name.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['name' => (string) $this->route('name')]);
    }
}
