<?php

namespace App\Modules\Theme\Database\Factories;

use App\Modules\Theme\Enums\ThemeHistoryActionEnum;
use App\Modules\Theme\Models\ThemeHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ThemeHistory>
 */
class ThemeHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'theme_slug' => 'default',
            'version' => '1.0.0',
            'action' => ThemeHistoryActionEnum::Installed,
            'user_id' => null,
        ];
    }
}
