<?php

namespace App\Repositories;

use App\Contracts\ModuleRepositoryContract;
use App\Models\Module;
use Illuminate\Support\Collection;
use Tagler\Crud\Repositories\EloquentRepository;

class ModuleRepository extends EloquentRepository implements ModuleRepositoryContract
{
    public function __construct(Module $model)
    {
        parent::__construct($model);
    }

    public function allKeyed(): Collection
    {
        return $this->model->newQuery()->get()->keyBy(fn (Module $module): string => $module->name->value);
    }
}
