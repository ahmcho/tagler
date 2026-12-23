<?php

namespace Tagler\Modules\Blog\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Tag;

interface PostRepositoryContract extends EloquentRepositoryContract, ImportableRepositoryContract
{
    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, Post>
     */
    public function findByIds(array $ids): Collection;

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
     * The live post that holds this slug in this locale, with its translations, or null.
     */
    public function findLiveBySlug(string $locale, string $slug, CarbonInterface $now): ?Post;

    /**
     * One page of the live posts that have this locale, newest first, with translations, cover and author name. With
     * a term, only the posts in that category or with that tag.
     *
     * @return LengthAwarePaginator<int, Post>
     */
    public function livePage(string $locale, CarbonInterface $now, int $perPage, int $page, Category|Tag|null $term = null): LengthAwarePaginator;

    /**
     * Up to `$limit` other live posts in this locale, ranked by shared tags, then shared categories, then newest,
     * with translations, cover and author name.
     *
     * @return Collection<int, Post>
     */
    public function relatedLive(Post $post, string $locale, CarbonInterface $now, int $limit): Collection;

    /**
     * The live post in this locale just newer (`$newer`) or just older than this one in the list order, with its
     * translations, or null.
     */
    public function adjacentLive(Post $post, string $locale, CarbonInterface $now, bool $newer): ?Post;

    /**
     * The posts with the most views, with their translations. Only `id` and `view_count` are loaded. Posts without
     * views are left out.
     *
     * @return Collection<int, Post>
     */
    public function mostViewed(int $limit): Collection;

    /**
     * The ids of the posts that use this image as their cover.
     *
     * @return list<int>
     */
    public function idsWithCover(int $mediaId): array;

    /**
     * Adds one view without touching `updated_at` or running model events, so the cached props stay.
     */
    public function incrementViews(int $postId): void;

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

    /**
     * Links an imported post to its categories, its tags and its cover.
     *
     * @param  list<int>  $categoryIds
     * @param  list<int>  $tagIds
     */
    public function linkImported(int $postId, array $categoryIds, array $tagIds, ?int $coverId): void;
}
