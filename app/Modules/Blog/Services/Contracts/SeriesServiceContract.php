<?php

namespace App\Modules\Blog\Services\Contracts;

use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Models\Series;
use Crud\Services\Contracts\BaseCrudServiceContract;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface SeriesServiceContract extends BaseCrudServiceContract
{
    /**
     * @param  array<string, mixed>  $payload  Validated input: a title per locale
     */
    public function create(array $payload): Model;

    /**
     * @param  array<string, mixed>  $payload  Validated input: a title per locale
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * The parts in reading order, with their translations loaded.
     *
     * @return Collection<int, Post>
     */
    public function parts(Series $series): Collection;

    /**
     * Saves a new reading order. The ids must be exactly the series' parts.
     *
     * @param  list<int>  $postIds
     */
    public function reorder(Series $series, array $postIds): void;
}
