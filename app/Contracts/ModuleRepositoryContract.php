<?php

namespace App\Contracts;

use App\Models\Module;
use Illuminate\Support\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;

interface ModuleRepositoryContract extends EloquentRepositoryContract
{
    /**
     * @return Collection<string, Module> module name => row
     */
    public function allKeyed(): Collection;
}
