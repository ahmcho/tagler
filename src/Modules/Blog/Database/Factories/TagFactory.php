<?php

namespace Tagler\Modules\Blog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Tagler\Modules\Blog\Models\Tag;

/**
 * Creates a tag. Add a locale with `withName()`.
 *
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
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
        return $this->afterCreating(function (Tag $tag) use ($locale, $name, $slug): void {
            $name ??= fake()->unique()->words(2, true);
            assert(is_string($name));

            $tag->syncTranslations([
                $locale ?? config('app.locale') => ['name' => $name, 'slug' => $slug ?? Str::slug($name)],
            ]);
        });
    }
}
