<?php

namespace Tagler\Modules\Auth\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Auth\Models\Permission;
use Tagler\Modules\Auth\Repositories\Contracts\PermissionRepositoryContract;

class PermissionRepository extends EloquentRepository implements PermissionRepositoryContract
{
    public function __construct(Permission $model)
    {
        parent::__construct($model);
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    public function search(string $term): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->select(['id', 'name', 'description'])
            ->where('name', 'like', "%{$term}%")
            ->orderBy('name')
            ->paginate(20);
    }
}
