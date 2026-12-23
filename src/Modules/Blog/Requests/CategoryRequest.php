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

        $rules = [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'translations' => ['required', 'array:'.implode(',', LocaleEnum::codes())],
        ];

        foreach (LocaleEnum::codes() as $locale) {
            $required = $locale === LocaleEnum::default() ? 'required' : 'nullable';

            $rules["translations.{$locale}.name"] = [$required, 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = [$required, 'string', 'max:255', 'regex:'.config('modules.blog.slug_pattern')];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['parent_id' => __('blog.fields.parent_category')];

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
                    $this->checkParent($validator);
                }
            },
        ];
    }

    private function isSave(): bool
    {
        return in_array($this->scenario, [self::SCENARIO_INSERT, self::SCENARIO_UPDATE], true);
    }

    /**
     * A category cannot move into its own branch.
     */
    private function checkParent(Validator $validator): void
    {
        $category = $this->route('category');

        if (! $category instanceof Category || ! $this->filled('parent_id') || $validator->errors()->has('parent_id')) {
            return;
        }

        if (app(CategoryServiceContract::class)->isInBranch($category, $this->integer('parent_id'))) {
            $validator->errors()->add('parent_id', __('blog.errors.category_parent_in_branch'));
        }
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
