<?php

namespace Tagler\Modules\Media\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Media\Models\MediaFolder;

/**
 * @extends Factory<MediaFolder>
 */
class MediaFolderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'name' => fake()->unique()->words(2, true),
        ];
    }
}
