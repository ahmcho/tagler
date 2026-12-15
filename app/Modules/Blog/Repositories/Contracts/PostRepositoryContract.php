<?php

namespace App\Modules\Blog\Repositories\Contracts;

use App\Modules\Blog\Models\Post;
use Carbon\CarbonInterface;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Database\Eloquent\Collection;

interface PostRepositoryContract extends EloquentRepositoryContract
{
    /**
     * Whether another post already uses this slug in this locale.
     */
    public function slugIsTaken(string $locale, string $slug, ?int $ignorePostId = null): bool;

    /**
     * The other parts of a series in reading order.
     *
     * @return Collection<int, Post>
     */
    public function seriesParts(int $seriesId, ?int $ignorePostId = null): Collection;

    /**
     * Writes the series position of each post. Model events do not run, so the caller clears the cache.
     *
     * @param  array<int, int>  $positions  post id => position
     */
    public function savePositions(array $positions): void;

    /**
     * Takes every part out of the series. Model events do not run, so the caller clears the cache.
     */
    public function detachSeries(int $seriesId): void;

    /**
     * Scheduled posts whose publish time has passed.
     *
     * @return Collection<int, Post>
     */
    public function dueScheduledPosts(CarbonInterface $now): Collection;
}
