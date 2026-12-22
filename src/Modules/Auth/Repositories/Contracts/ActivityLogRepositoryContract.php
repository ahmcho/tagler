<?php

namespace Tagler\Modules\Auth\Repositories\Contracts;

use Carbon\CarbonImmutable;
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

    /**
     * The number of entries on each day (`2026-12-22`) or month (`2026-12`), in the timezone of `$since`.
     * Days and months with no entries are not in the result.
     *
     * @return array<string, int> day or month => entries
     */
    public function countCreatedSince(CarbonImmutable $since, bool $perMonth = false): array;
}
