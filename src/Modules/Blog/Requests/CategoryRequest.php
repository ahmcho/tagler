<?php

namespace Tagler\Modules\Blog\Requests;

use Illuminate\Contracts\Validation\Validator;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Services\Contracts\CategoryServiceContract;
use Tagler\Modules\Pages\Concerns\FiltersQuery;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class CategoryRequest extends AppFormRequest
{
    use FiltersQuery;

    /** Lowercase letters and digits in groups joined by single hyphens. */
    private const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    protected ?string $sortBy = 'updated_at';

    /** @var array<int, string> */
    protected array $customFilters = ['name'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! $this->isSave()) {
            return ['name' => ['nullable', 'string', 'max:255']];
        }

        $rules = ['translations' => ['required', 'array:'.implode(',', LocaleEnum::codes())]];

        foreach (LocaleEnum::codes() as $locale) {
            $required = $locale === LocaleEnum::default() ? 'required' : 'nullable';

            $rules["translations.{$locale}.name"] = [$required, 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = [$required, 'string', 'max:255', 'regex:'.self::SLUG_PATTERN];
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
            $attributes["translations.{$locale}.name"] = __('blog.fields.name', ['locale' => $locale]);
            $attributes["translations.{$locale}.slug"] = __('blog.fields.slug', ['locale' => $locale]);
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['translations.*.slug.regex' => __('blog.errors.invalid_slug')];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->isSave()) {
                    $this->checkEachLocale($validator);
                }
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'updated_at'];
    }

    private function isSave(): bool
    {
        return in_array($this->scenario, [self::SCENARIO_INSERT, self::SCENARIO_UPDATE], true);
    }

    /**
     * A locale with any value needs both a name and a slug, and its slug must be free in that locale.
     */
    private function checkEachLocale(Validator $validator): void
    {
        $routeCategory = $this->route('category');
        $category = $routeCategory instanceof Category ? $routeCategory : null;

        foreach (LocaleEnum::codes() as $locale) {
            $name = $this->input("translations.{$locale}.name");
            $slug = $this->input("translations.{$locale}.slug");

            if ((! filled($name) && ! filled($slug))
                || $validator->errors()->hasAny(["translations.{$locale}.name", "translations.{$locale}.slug"])) {
                continue;
            }

            if (! filled($name) || ! filled($slug)) {
                $validator->errors()->add("translations.{$locale}.slug", __('blog.errors.term_needs_name_and_slug', ['locale' => $locale]));

                continue;
            }

            if (app(CategoryServiceContract::class)->slugIsTaken($locale, (string) $slug, $category?->id)) {
                $validator->errors()->add("translations.{$locale}.slug", __('blog.errors.category_slug_taken', ['slug' => $slug]));
            }
        }
    }
}
