<?php

namespace Tagler\Modules\Auth\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;

class UserRepository extends EloquentRepository implements UserRepositoryContract
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function countWithRole(string $roleName): int
    {
        return $this->model->newQuery()->role($roleName)->count();
    }

    public function findByEmail(string $email): ?User
    {
        /** @var User|null $user */
        $user = $this->model->newQuery()->where('email', $email)->first();

        return $user;
    }

    public function search(string $term): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->select(['id', 'name'])
            ->whereLike('name', "%{$term}%")
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20);
    }

    /**
     * Users that hold the given role.
     *
     * @param  Builder<User>  $query
     */
    protected function addRoleCondition(Builder $query, mixed $roleId): void
    {
        $query->whereHas('roles', fn (Builder $roles) => $roles->where('roles.id', (int) $roleId));
    }
}
