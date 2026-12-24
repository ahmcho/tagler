<?php

namespace Database\Factories;

use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ModuleEnum::Blog,
            'title' => 'modules.blog.title',
            'description' => 'modules.blog.description',
            'is_toggleable' => true,
            'status' => ModelStatusEnum::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => ModelStatusEnum::Inactive]);
    }
}
