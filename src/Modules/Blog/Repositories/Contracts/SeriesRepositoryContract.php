<?php

namespace Tagler\Modules\Blog\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Blog\Models\Series;

interface SeriesRepositoryContract extends EloquentRepositoryContract, ImportableRepositoryContract
{
    /**
     * One page of series whose default-locale title contains the term, with their translations loaded.
     *
     * @return LengthAwarePaginator<int, Series>
     */
    public function search(string $term): LengthAwarePaginator;
}
