<?php

namespace Tagler\Modules\Theme\Requests;

use Closure;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Support\ThemePackageReader;

/**
 * The new name of a source, for a rename or a duplicate. The name must be free in the theme for the route's type.
 * An asset name is a path that keeps the extension of the old name, so a CSS file stays CSS.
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
        $type = ThemeSourceTypeEnum::tryFrom((string) $this->route('type'));
        $pattern = $type === ThemeSourceTypeEnum::Asset ? ThemePackageReader::ASSET_NAME_PATTERN : '[a-z0-9][a-z0-9-]{0,63}';

        return [
            'new_name' => [
                'required',
                'string',
                'regex:#^'.$pattern.'$#',
                'different:name',
                function (string $attribute, mixed $value, Closure $fail) use ($type): void {
                    $extension = pathinfo((string) $this->route('name'), PATHINFO_EXTENSION);

                    if ($type === ThemeSourceTypeEnum::Asset && pathinfo((string) $value, PATHINFO_EXTENSION) !== $extension) {
                        $fail(__('theme.errors.extension_changed', ['extension' => $extension]));

                        return;
                    }

                    $theme = app(ThemeServiceContract::class)->findOrFail((string) $this->route('slug'));

                    if ($type !== null && $theme->has($type, (string) $value)) {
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
