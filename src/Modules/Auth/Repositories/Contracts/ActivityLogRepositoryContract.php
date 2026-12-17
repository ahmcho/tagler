<?php

namespace Tagler\Modules\Auth\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Tagler\Modules\Auth\Models\ActivityLog;

interface ActivityLogRepositoryContract
{
    /**
     * @param  array<string, mixed>  $filters  Keys: event, subject_type, subject_id, causer_id, sort, direction
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    public function getAllPaginated(array $filters, int $perPage): LengthAwarePaginator;

    public function findOrFail(string $id): ActivityLog;
}
