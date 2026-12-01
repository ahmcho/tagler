<?php

namespace App\Modules\Theme\Repositories\Contracts;

use App\Modules\Theme\Models\Theme;
use Crud\Repositories\Contracts\EloquentRepositoryContract;

interface ThemeRepositoryContract extends EloquentRepositoryContract
{
    public function findBySlug(string $slug): ?Theme;
}
