<?php

namespace Tagler\Modules\Blog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Models\BlogImportDump;

/**
 * Creates only the record. It creates no database on the import server.
 *
 * @extends Factory<BlogImportDump>
 */
class BlogImportDumpFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'october_'.fake()->unique()->lexify('????????');

        return [
            'source' => BlogImportSourceEnum::October,
            'file_name' => 'old-site.sql',
            'database' => $name,
            'username' => $name,
            'password' => fake()->password(),
            'prefix' => '',
        ];
    }
}
