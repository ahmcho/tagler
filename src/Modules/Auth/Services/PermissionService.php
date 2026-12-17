<?php

namespace Tagler\Modules\Auth\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Auth\Repositories\Contracts\PermissionRepositoryContract;
use Tagler\Modules\Auth\Services\Contracts\PermissionServiceContract;

class PermissionService extends BaseCrudService implements PermissionServiceContract
{
    public function __construct(PermissionRepositoryContract $repository)
    {
        parent::__construct($repository);
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    public function search(string $term): LengthAwarePaginator
    {
        return $this->repository->search(term: $term);
    }
}
