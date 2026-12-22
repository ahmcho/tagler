<?php

namespace Tagler\Modules\Auth\Repositories;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection as MongoCollection;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Repositories\Contracts\ActivityLogRepositoryContract;

/**
 * Reads the activity log from MongoDB. Causers are users in SQL, so they are loaded
 * with one query per page and attached to each entry.
 */
class ActivityLogRepository implements ActivityLogRepositoryContract
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    public function getAllPaginated(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = ActivityLog::query();

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters);

        $paginator = $query->paginate($perPage);

        $this->attachCausers($paginator->getCollection());

        return $paginator;
    }

    public function findOrFail(string $id): ActivityLog
    {
        $log = ActivityLog::query()->findOrFail($id);

        $this->attachCausers(collect([$log]));

        return $log;
    }

    public function countCreatedSince(CarbonImmutable $since, bool $perMonth = false): array
    {
        /** @var list<array{_id: string, total: int}> $rows */
        $rows = ActivityLog::raw(fn (MongoCollection $collection): array => $collection->aggregate([
            ['$match' => ['created_at' => ['$gte' => new UTCDateTime($since)]]],
            ['$group' => [
                '_id' => ['$dateToString' => [
                    'date' => '$created_at',
                    'format' => $perMonth ? '%Y-%m' : '%Y-%m-%d',
                    'timezone' => $since->timezoneName,
                ]],
                'total' => ['$sum' => 1],
            ]],
            ['$sort' => ['_id' => 1]],
        ], ['typeMap' => ['root' => 'array', 'document' => 'array']])->toArray());

        return array_column($rows, 'total', '_id');
    }

    /**
     * A filter with a falsy value adds no condition.
     *
     * @param  Builder<ActivityLog>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['event'] ?? null, fn (Builder $query, $event) => $query->where('event', $event))
            ->when($filters['subject_type'] ?? null, fn (Builder $query, $type) => $query->where('subject_type', $type))
            ->when($filters['subject_id'] ?? null, fn (Builder $query, $id) => $query->where('subject_id', (int) $id))
            ->when($filters['causer_id'] ?? null, fn (Builder $query, $id) => $query->where('causer_id', (int) $id));
    }

    /**
     * Sorts by created_at descending unless the request names a column and direction.
     *
     * @param  Builder<ActivityLog>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applySort(Builder $query, array $filters): void
    {
        $sortColumn = $filters['sort'] ?? 'created_at';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortColumn, $direction);
    }

    /**
     * @param  Collection<int, ActivityLog>  $logs
     */
    private function attachCausers(Collection $logs): void
    {
        $userMorphClass = (new User)->getMorphClass();

        $causerIds = $logs
            ->where('causer_type', $userMorphClass)
            ->pluck('causer_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $causers = $causerIds === []
            ? collect()
            : User::query()->whereIn('id', $causerIds)->get()->keyBy('id');

        $logs->each(function (ActivityLog $log) use ($causers, $userMorphClass): void {
            $log->setRelation('causer', $log->causer_type === $userMorphClass ? $causers->get($log->causer_id) : null);
        });
    }
}
