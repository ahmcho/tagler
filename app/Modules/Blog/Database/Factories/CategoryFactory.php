<?php

namespace App\Modules\Blog\Database\Factories;

use App\Modules\Blog\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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

    /**
     * Adds one locale. The slug defaults to the slug of the name.
     */
    public function withName(?string $locale = null, ?string $name = null, ?string $slug = null): static
    {
        return $this->afterCreating(function (Category $category) use ($locale, $name, $slug): void {
            $name ??= fake()->unique()->words(2, true);

            $category->syncTranslations([
                $locale ?? config('app.locale') => ['name' => $name, 'slug' => $slug ?? Str::slug($name)],
            ]);
        });
    }
}
