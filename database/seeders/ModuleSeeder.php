<?php

namespace Database\Seeders;

use App\Contracts\ModuleServiceContract;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * The container runs this on each start. The status of an existing module does not change.
     */
    public function run(ModuleServiceContract $modules): void
    {
        $modules->sync();
    }
}
