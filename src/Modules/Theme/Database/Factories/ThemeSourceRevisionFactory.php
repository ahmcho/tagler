<?php

namespace Tagler\Modules\Theme\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;

/**
 * @extends Factory<ThemeSourceRevision>
 */
class ThemeSourceRevisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'theme_source_id' => ThemeSource::factory(),
            'user_id' => null,
            'snapshot' => ['body' => '<div>'.fake()->sentence().'</div>'],
        ];
    }
}
