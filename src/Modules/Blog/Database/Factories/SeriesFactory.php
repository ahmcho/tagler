<?php

namespace Tagler\Modules\Blog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Blog\Models\Series;

/**
 * Creates a series. Add a title with `withTitle()`.
 *
 * @extends Factory<Series>
 */
class SeriesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }

    public function withTitle(?string $locale = null, ?string $title = null): static
    {
        return $this->afterCreating(fn (Series $series) => $series->syncTranslations([
            $locale ?? config('app.locale') => ['title' => $title ?? fake()->sentence(2)],
        ]));
    }
}
