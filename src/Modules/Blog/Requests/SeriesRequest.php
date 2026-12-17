<?php

namespace Tagler\Modules\Blog\Requests;

use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Pages\Concerns\FiltersQuery;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class SeriesRequest extends AppFormRequest
{
    use FiltersQuery;

    protected ?string $sortBy = 'updated_at';

    /** @var array<int, string> */
    protected array $customFilters = ['title'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! in_array($this->scenario, [self::SCENARIO_INSERT, self::SCENARIO_UPDATE], true)) {
            return ['title' => ['nullable', 'string', 'max:255']];
        }

        $rules = ['translations' => ['required', 'array:'.implode(',', LocaleEnum::codes())]];

        foreach (LocaleEnum::codes() as $locale) {
            $rules["translations.{$locale}.title"] = [$locale === LocaleEnum::default() ? 'required' : 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (LocaleEnum::codes() as $locale) {
            $attributes["translations.{$locale}.title"] = __('blog.fields.title', ['locale' => $locale]);
        }

        return $attributes;
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'updated_at'];
    }
}
