<?php

namespace Tagler\Modules\Auth\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Repositories\Contracts\ActivityLogRepositoryContract;
use Tagler\Modules\Auth\Services\Contracts\ActivityLogServiceContract;

class ActivityLogService implements ActivityLogServiceContract
{
    public function __construct(private readonly ActivityLogRepositoryContract $repository) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    public function getAllPaginated(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->repository->getAllPaginated(filters: $filters, perPage: $perPage);
    }

    public function findOrFail(string $id): ActivityLog
    {
        return $this->repository->findOrFail($id);
    }
}
