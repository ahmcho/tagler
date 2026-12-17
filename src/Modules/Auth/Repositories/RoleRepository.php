<?php

namespace Tagler\Modules\Auth\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Auth\Repositories\Contracts\RoleRepositoryContract;

class RoleRepository extends EloquentRepository implements RoleRepositoryContract
{
    public function __construct(Role $model)
    {
        parent::__construct($model);
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    public function search(string $term): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->select(['id', 'name'])
            ->where('name', 'like', "%{$term}%")
            ->orderBy('name')
            ->paginate(20);
    }

    /**
     * Roles that hold the given permission.
     *
     * @param  Builder<Role>  $query
     */
    protected function addPermissionCondition(Builder $query, mixed $permissionId): void
    {
        $query->whereHas('permissions', fn (Builder $permissions) => $permissions->where('permissions.id', (int) $permissionId));
    }
}
