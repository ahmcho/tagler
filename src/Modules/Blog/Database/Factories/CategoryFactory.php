<?php

namespace Tagler\Modules\Blog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Tagler\Modules\Blog\Models\Category;

/**
 * Creates a category. Add a locale with `withName()`.
 *
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }

    public function childOf(Category $parent): static
    {
        return $this->state(['parent_id' => $parent->id]);
    }

    /**
     * Adds one locale. The slug defaults to the slug of the name.
     */
    public function withName(?string $locale = null, ?string $name = null, ?string $slug = null): static
    {
        return $this->afterCreating(function (Category $category) use ($locale, $name, $slug): void {
            $name ??= fake()->unique()->words(2, true);
            assert(is_string($name));

            $category->syncTranslations([
                $locale ?? config('app.locale') => ['name' => $name, 'slug' => $slug ?? Str::slug($name)],
            ]);
        });
    }
}
