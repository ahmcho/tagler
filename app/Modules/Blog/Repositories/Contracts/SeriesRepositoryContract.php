<?php

namespace App\Modules\Blog\Repositories\Contracts;

use App\Modules\Blog\Models\Series;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SeriesRepositoryContract extends EloquentRepositoryContract
{
    /**
     * One page of series whose default-locale title contains the term, with their translations loaded.
     *
     * @return LengthAwarePaginator<int, Series>
     */
    public function search(string $term): LengthAwarePaginator;
}
