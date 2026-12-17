<?php

namespace Tagler\Modules\Translation\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Translation\Models\Translation;

interface TranslationRepositoryContract extends EloquentRepositoryContract
{
    /**
     * All locale rows for a single group+key pair.
     *
     * @return Collection<int, Translation>
     */
    public function findAllLocalesFor(string $group, string $key): Collection;

    /**
     * All rows of a group whose key starts with the prefix, any locale. `_` and `%` in the prefix match literally.
     *
     * @return Collection<int, Translation>
     */
    public function findByKeyPrefix(string $group, string $prefix): Collection;

    /**
     * Distinct non-null `table` values for a locale, alphabetically.
     *
     * @return array<int, string>
     */
    public function findDistinctTables(string $lang): array;

    /**
     * Rows with the given ids, any locale.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Translation>
     */
    public function findByIds(array $ids): Collection;

    /**
     * The key's prefix, when it names an actual database table.
     */
    public function findTableFor(string $group, string $key): ?string;
}
