<?php

namespace App\Modules\Blog\Database\Factories;

use App\Modules\Blog\Models\Series;
use Illuminate\Database\Eloquent\Factories\Factory;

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
