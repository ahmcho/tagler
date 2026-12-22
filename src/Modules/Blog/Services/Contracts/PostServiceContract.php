<?php

namespace Tagler\Modules\Blog\Services\Contracts;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Models\Tag;

interface PostServiceContract extends BaseCrudServiceContract
{
    /**
     * @param  array<string, mixed>  $payload  Validated input: status, publish time, author, series, cover and translations per locale
     */
    public function create(array $payload): Model;

    /**
     * @param  array<string, mixed>  $payload  Validated input: status, publish time, author, series, cover and translations per locale
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    public function publish(Post $post): Post;

    public function unpublish(Post $post): Post;

    /**
     * Sets one status on many posts. Scheduled gives every post the same publish date and time. Published gives the
     * current date and time to the posts without a date. Ids with no post are ignored. Returns how many posts were
     * found.
     *
     * @param  array<int, int>  $ids
     */
    public function updateStatusMany(array $ids, PostStatusEnum $status, ?string $publishDate = null, ?string $publishTime = null): int;

    /**
     * Deletes many posts with everything they own. Ids with no post are ignored. Returns how many posts were deleted.
     *
     * @param  array<int, int>  $ids
     */
    public function deleteMany(array $ids): int;

    /**
     * Publishes each scheduled post whose publish time has passed. Returns how many posts changed.
     */
    public function publishDueScheduled(CarbonInterface $now): int;

    /**
     * The newest revisions of the post, newest first, up to the configured number to keep.
     *
     * @return Collection<int, PostRevision>
     */
    public function revisions(Post $post): Collection;

    /**
     * The revision when it belongs to the post, otherwise null.
     */
    public function findRevision(Post $post, int $revisionId): ?PostRevision;

    public function slugIsTaken(string $locale, string $slug, ?int $ignorePostId = null): bool;

    /**
     * One page of users for the author select.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function searchAuthors(string $term): LengthAwarePaginator;

    /**
     * One page of series for the series select.
     *
     * @return LengthAwarePaginator<int, Series>
     */
    public function searchSeries(string $term): LengthAwarePaginator;

    /**
     * One page of categories for the post form, with their translations loaded.
     *
     * @return LengthAwarePaginator<int, Category>
     */
    public function searchCategories(string $term): LengthAwarePaginator;

    /**
     * One page of tags for the post form, with their translations loaded.
     *
     * @return LengthAwarePaginator<int, Tag>
     */
    public function searchTags(string $term): LengthAwarePaginator;
}
