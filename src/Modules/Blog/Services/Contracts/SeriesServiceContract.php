<?php

namespace Tagler\Modules\Blog\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;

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
