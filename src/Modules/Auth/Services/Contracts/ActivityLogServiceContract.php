<?php

namespace Tagler\Modules\Auth\Services\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Tagler\Modules\Auth\Models\ActivityLog;

interface ActivityLogServiceContract
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    public function getAllPaginated(array $filters, int $perPage): LengthAwarePaginator;

    public function findOrFail(string $id): ActivityLog;
}
