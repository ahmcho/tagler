<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Tagler\Modules\Auth\Database\Seeders\AdminUserSeeder;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Tagler\Modules\Theme\Database\Seeders\ThemeSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call([
            ModuleSeeder::class,
            RolesAndPermissionsSeeder::class,
            AdminUserSeeder::class,
            ThemeSeeder::class,
        ]);
    }
}
