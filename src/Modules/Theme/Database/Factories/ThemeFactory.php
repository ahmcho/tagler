<?php

namespace Tagler\Modules\Theme\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Theme\Models\Theme;

/**
 * @extends Factory<Theme>
 */
class ThemeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->regexify('[a-z]{3}[a-z0-9]{4}'),
            'name' => fake()->words(2, true),
            'version' => '1.0.0',
            'description' => fake()->sentence(),
            'author' => fake()->company(),
            'settings_schema' => null,
            'settings_values' => null,
            'is_active' => false,
        ];
    }
}
