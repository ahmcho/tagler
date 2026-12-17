<?php

namespace Tagler\Modules\Auth\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;

interface PermissionRepositoryContract extends EloquentRepositoryContract
{
    /**
     * Permissions whose name contains the term, one page.
     *
     * @return LengthAwarePaginator<int, Model>
     */
    public function search(string $term): LengthAwarePaginator;
}
