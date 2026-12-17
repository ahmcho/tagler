<?php

namespace App\Modules\Theme\Database\Factories;

use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Models\ThemeRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ThemeRevision>
 */
class ThemeRevisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'theme_id' => Theme::factory(),
            'user_id' => null,
            'snapshot' => [
                'name' => fake()->words(2, true),
                'version' => '1.0.0',
                'description' => null,
                'author' => null,
                'settings_schema' => [],
                'translations' => [],
                'sources' => [['type' => 'template', 'name' => 'home', 'locale' => null, 'body' => '<h1>{{ page.title }}</h1>']],
            ],
        ];
    }
}
