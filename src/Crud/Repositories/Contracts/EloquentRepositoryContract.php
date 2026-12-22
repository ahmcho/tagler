<?php

namespace Tagler\Crud\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;

interface EloquentRepositoryContract
{
    public function all(array $columns = ['*'], array $relations = []): Collection;

    public function getAllPaginated(
        array $columns = ['*'],
        array $conditions = [],
        array $relations = [],
        array $params = [],
        ?string $sorting = null,
        ?int $perPage = 20,
        ?array $customConditions = [],
        ?string $customSorting = null,
        ?array $customRelations = [],
    ): LengthAwarePaginator;

    public function allTrashed(): Collection;

    public function count(array $conditions = []): int;

    /**
     * The number of rows for each value of the column. Values with no rows are not in the result.
     *
     * @return array<string, int> value => rows
     */
    public function countBy(string $column): array;

    /**
     * The number of rows created on each day (`2026-12-22`) or month (`2026-12`), in the timezone of `$since`.
     * Days and months with no rows are not in the result.
     *
     * @return array<string, int> day or month => rows
     */
    public function countCreatedSince(CarbonImmutable $since, bool $perMonth = false): array;

    public function findById(
        int|Model $modelOrModelId,
        array $columns = ['*'],
        array $relations = [],
        array $customRelations = [],
        array $appends = []
    ): Model;

    /**
     * The rows with the given ids, in one query. Ids with no row are ignored.
     *
     * @param  array<int, int>  $ids
     */
    public function findByIds(array $ids): Collection;

    public function findTrashedById(int $modelId): Model;

    public function findOnlyTrashedById(int $modelId): Model;

    public function pluck(
        string|Expression $column,
        ?string $key = null,
        array $conditions = []
    ): array;

    public function create(array $payload): Model;

    public function updateOrCreate(array $attributes, array $payload = []): Builder|Model;

    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * Updates the rows in one query and returns how many changed. No model events run, so the caller does the work
     * of the observers and the activity log.
     *
     * @param  array<int, int>  $ids
     * @param  array<string, mixed>  $payload
     */
    public function updateByIds(array $ids, array $payload): int;

    public function deleteById(int|Model $modelOrModelId): bool;

    /**
     * Deletes the rows in one query and returns how many are gone. No model events run, so the caller does the work
     * of the observers and the activity log. A soft-deleting model is trashed.
     *
     * @param  array<int, int>  $ids
     */
    public function deleteByIds(array $ids): int;

    public function restoreById(int $modelId): bool;

    public function permanentlyDeleteById(int $modelId): bool;
}
