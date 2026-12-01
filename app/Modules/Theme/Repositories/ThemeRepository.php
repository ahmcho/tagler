<?php

namespace App\Modules\Theme\Repositories;

use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use Crud\Repositories\EloquentRepository;

class ThemeRepository extends EloquentRepository implements ThemeRepositoryContract
{
    public function __construct(Theme $model)
    {
        parent::__construct($model);
    }

    public function findBySlug(string $slug): ?Theme
    {
        return $this->model->newQuery()->where('slug', $slug)->first();
    }
}
