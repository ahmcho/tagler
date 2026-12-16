<?php

namespace App\Modules\Theme\Database\Factories;

use App\Modules\Theme\Models\ThemeSource;
use App\Modules\Theme\Models\ThemeSourceRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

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
