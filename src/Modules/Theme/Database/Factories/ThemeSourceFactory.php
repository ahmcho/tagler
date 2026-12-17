<?php

namespace Tagler\Modules\Theme\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeSource;

/**
 * @extends Factory<ThemeSource>
 */
class ThemeSourceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'theme_id' => Theme::factory(),
            'type' => ThemeSourceTypeEnum::Partial,
            'name' => fake()->unique()->regexify('[a-z]{4}[a-z0-9-]{4}'),
            'locale' => null,
            'body' => '<div>'.fake()->sentence().'</div>',
        ];
    }

    public function layout(string $name = 'default'): static
    {
        return $this->state(['type' => ThemeSourceTypeEnum::Layout, 'name' => $name]);
    }

    public function template(string $name): static
    {
        return $this->state(['type' => ThemeSourceTypeEnum::Template, 'name' => $name]);
    }

    public function content(string $name, string $locale): static
    {
        return $this->state(['type' => ThemeSourceTypeEnum::Content, 'name' => $name, 'locale' => $locale]);
    }
}
