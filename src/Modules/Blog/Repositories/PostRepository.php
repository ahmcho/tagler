<?php

namespace Tagler\Modules\Blog\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Blog\Concerns\HasImportWrites;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

class PostRepository extends EloquentRepository implements PostRepositoryContract
{
    use HasImportWrites;

    public function __construct(Post $model)
    {
        parent::__construct($model);
    }

    public function linkImported(int $postId, array $categoryIds, array $tagIds, ?int $coverId): void
    {
        DB::table('category_post')->insert(array_map(fn (int $id): array => ['category_id' => $id, 'post_id' => $postId], $categoryIds));
        DB::table('post_tag')->insert(array_map(fn (int $id): array => ['tag_id' => $id, 'post_id' => $postId], $tagIds));

        if ($coverId !== null) {
            DB::table('mediables')->insert([
                'media_id' => $coverId,
                'mediable_type' => $this->model->getMorphClass(),
                'mediable_id' => $postId,
                'collection' => MediaCollectionEnum::CoverCollection->value,
                'position' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function slugIsTaken(string $locale, string $slug, ?int $ignorePostId = null): bool
    {
        return $this->model->newQuery()
            ->whereHas('translations', fn (Builder $translations) => $translations
                ->where('locale', $locale)
                ->where('field', 'slug')
                ->where('value', $slug))
            ->when($ignorePostId !== null, fn (Builder $query) => $query->whereKeyNot($ignorePostId))
            ->exists();
    }

    /**
     * @return Collection<int, Post>
     */
    public function seriesParts(int $seriesId, ?int $ignorePostId = null): Collection
    {
        return $this->model->newQuery()
            ->where('series_id', $seriesId)
            ->when($ignorePostId !== null, fn (Builder $query) => $query->whereKeyNot($ignorePostId))
            ->orderBy('series_position')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<int, int>  $positions
     */
    public function savePositions(array $positions): void
    {
        foreach ($positions as $postId => $position) {
            $this->model->newQuery()->whereKey($postId)->update(['series_position' => $position]);
        }
    }

    /**
     * Translations, meta and cover links have no foreign key to the post, and a mass delete runs no model events,
     * so their rows are deleted here. Revisions, categories and tags go by foreign key.
     */
    public function deleteByIds(array $ids): int
    {
        return DB::transaction(function () use ($ids): int {
            $morphType = $this->model->getMorphClass();

            $this->model->translations()->getRelated()->newQuery()
                ->where('translatable_type', $morphType)
                ->whereIn('translatable_id', $ids)
                ->delete();
            $this->model->seoMeta()->getRelated()->newQuery()
                ->where('metable_type', $morphType)
                ->whereIn('metable_id', $ids)
                ->delete();
            DB::table('mediables')
                ->where('mediable_type', $morphType)
                ->whereIn('mediable_id', $ids)
                ->delete();

            return parent::deleteByIds($ids);
        });
    }

    public function findLiveBySlug(string $locale, string $slug, CarbonInterface $now): ?Post
    {
        return $this->model->newQuery()
            ->whereHas('translations', fn (Builder $translations) => $translations
                ->where('locale', $locale)
                ->where('field', 'slug')
                ->where('value', $slug))
            ->tap(fn (Builder $query) => $this->whereStatusIsLive($query, $now))
            ->with('translations')
            ->first();
    }

    public function livePage(string $locale, CarbonInterface $now, int $perPage, int $page, Category|Tag|null $term = null): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->whereLiveIn($query, $locale, $now))
            ->when($term !== null, fn (Builder $query) => $query->whereHas(
                $term instanceof Category ? 'categories' : 'tags',
                fn (Builder $terms) => $term instanceof Category
                    ? $terms->whereBetween('categories._lft', [$term->_lft, $term->_rgt])
                    : $terms->whereKey($term?->id),
            ))
            ->with(['translations', 'cover', 'author:id,name'])
            ->orderByRaw("COALESCE(posts.publish_date + COALESCE(posts.publish_time, time '00:00'), '-infinity'::timestamp) DESC")
            ->orderByDesc('posts.id')
            ->paginate($perPage, ['posts.*'], 'page', $page);
    }

    /**
     * One query ranks every other live post: shared tags first, then shared categories, then the list order.
     *
     * @return Collection<int, Post>
     */
    public function relatedLive(Post $post, string $locale, CarbonInterface $now, int $limit): Collection
    {
        $shared = fn (string $pivot, string $column): string => "(select count(*) from {$pivot} as theirs"
            ." where theirs.post_id = posts.id and theirs.{$column} in"
            ." (select mine.{$column} from {$pivot} as mine where mine.post_id = ?))";

        return $this->model->newQuery()
            ->select('posts.*')
            ->selectRaw($shared('post_tag', 'tag_id').' as shared_tags', [$post->id])
            ->selectRaw($shared('category_post', 'category_id').' as shared_categories', [$post->id])
            ->tap(fn (Builder $query) => $this->whereLiveIn($query, $locale, $now))
            ->whereKeyNot($post->id)
            ->with(['translations', 'cover', 'author:id,name'])
            ->orderByDesc('shared_tags')
            ->orderByDesc('shared_categories')
            ->orderByRaw("COALESCE(posts.publish_date + COALESCE(posts.publish_time, time '00:00'), '-infinity'::timestamp) DESC")
            ->orderByDesc('posts.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Compares (moment, id) pairs, so posts with the same moment still have one fixed order.
     */
    public function adjacentLive(Post $post, string $locale, CarbonInterface $now, bool $newer): ?Post
    {
        $direction = $newer ? 'ASC' : 'DESC';

        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->whereLiveIn($query, $locale, $now))
            ->whereRaw(
                "(COALESCE(posts.publish_date + COALESCE(posts.publish_time, time '00:00'), '-infinity'::timestamp), posts.id) ".($newer ? '>' : '<')
                ." (select COALESCE(posts.publish_date + COALESCE(posts.publish_time, time '00:00'), '-infinity'::timestamp), posts.id from posts where posts.id = ?)",
                [$post->id],
            )
            ->with('translations')
            ->orderByRaw("COALESCE(posts.publish_date + COALESCE(posts.publish_time, time '00:00'), '-infinity'::timestamp) ".$direction)
            ->orderBy('posts.id', $direction)
            ->first();
    }

    public function mostViewed(int $limit): Collection
    {
        return $this->model->newQuery()
            ->select(['id', 'view_count'])
            ->where('view_count', '>', 0)
            ->with('translations')
            ->orderByDesc('view_count')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function idsWithCover(int $mediaId): array
    {
        return $this->model->newQuery()
            ->whereHas('cover', fn (Builder $media) => $media->whereKey($mediaId))
            ->pluck('id')
            ->all();
    }

    public function incrementViews(int $postId): void
    {
        $this->model->newQuery()->whereKey($postId)->toBase()->increment('view_count');
    }

    public function detachSeries(int $seriesId): void
    {
        $this->model->newQuery()->where('series_id', $seriesId)->update(['series_id' => null, 'series_position' => null]);
    }

    /**
     * @return Collection<int, Post>
     */
    public function dueScheduledPosts(CarbonInterface $now): Collection
    {
        return $this->model->newQuery()
            ->where('status', PostStatusEnum::Scheduled)
            ->tap(fn (Builder $query) => $this->whereLiveAt($query, $now))
            ->get();
    }

    /**
     * @param  Builder<Post>  $query
     */
    protected function addStatusCondition(Builder $query, mixed $status): void
    {
        if (! filled($status)) {
            return;
        }

        $query->where('posts.status', $status);
    }

    /**
     * Live means the same as `Post::isLive()`.
     *
     * @param  Builder<Post>  $query
     */
    protected function addLiveCondition(Builder $query, mixed $live): void
    {
        if (! in_array($live, ['1', '0'], true)) {
            return;
        }

        $isLive = fn (Builder $posts) => $this->whereStatusIsLive($posts, LocalDateFormatter::now());

        $live === '1' ? $query->where($isLive) : $query->whereNot($isLive);
    }

    /**
     * @param  Builder<Post>  $query
     */
    protected function addAuthorIdCondition(Builder $query, mixed $authorId): void
    {
        if (filled($authorId)) {
            $query->where('posts.author_id', (int) $authorId);
        }
    }

    /**
     * @param  Builder<Post>  $query
     */
    protected function addSeriesIdCondition(Builder $query, mixed $seriesId): void
    {
        if (filled($seriesId)) {
            $query->where('posts.series_id', (int) $seriesId);
        }
    }

    /**
     * @param  Builder<Post>  $query
     */
    protected function addCategoryIdCondition(Builder $query, mixed $categoryId): void
    {
        if (filled($categoryId)) {
            $query->whereHas('categories', fn (Builder $categories) => $categories->whereKey((int) $categoryId));
        }
    }

    /**
     * @param  Builder<Post>  $query
     */
    protected function addTagIdCondition(Builder $query, mixed $tagId): void
    {
        if (filled($tagId)) {
            $query->whereHas('tags', fn (Builder $tags) => $tags->whereKey((int) $tagId));
        }
    }

    /**
     * Matches the default-locale title, case-insensitive.
     *
     * @param  Builder<Post>  $query
     */
    protected function addTitleCondition(Builder $query, mixed $title): void
    {
        $title = trim((string) $title);

        if ($title === '') {
            return;
        }

        $query->whereHas('translations', fn (Builder $translations) => $translations
            ->where('locale', LocaleEnum::default())
            ->where('field', 'title')
            ->whereLike('value', "%{$title}%"));
    }

    /**
     * Sorts by the title in the default locale. Posts with no title in that locale sort first.
     *
     * @param  Builder<Post>  $query
     */
    protected function addTitleSorting(Builder $query, string $direction): void
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $query->orderByRaw(
            "(select value from model_translations where model_translations.translatable_type = ? and model_translations.translatable_id = posts.id and model_translations.locale = ? and model_translations.field = 'title' limit 1) ".$direction,
            [$this->model->getMorphClass(), LocaleEnum::default()],
        );
    }

    /**
     * A post with no publish date is live at once. Otherwise its date and time (time defaults to midnight) must not
     * be after `$now`, the same rule as `Post::publishAt()`.
     *
     * @param  Builder<Post>  $query
     */
    protected function whereLiveAt(Builder $query, CarbonInterface $now): void
    {
        $query->where(fn (Builder $live) => $live
            ->whereNull('posts.publish_date')
            ->orWhereRaw("(posts.publish_date + COALESCE(posts.publish_time, time '00:00')) <= ?", [$now->format('Y-m-d H:i:s')]));
    }

    /**
     * Live posts that exist in the locale.
     *
     * @param  Builder<Post>  $query
     */
    protected function whereLiveIn(Builder $query, string $locale, CarbonInterface $now): void
    {
        $query->whereHas('translations', fn (Builder $translations) => $translations
            ->where('locale', $locale)
            ->where('field', 'slug'))
            ->tap(fn (Builder $live) => $this->whereStatusIsLive($live, $now));
    }

    /**
     * @param  Builder<Post>  $query
     */
    protected function whereStatusIsLive(Builder $query, CarbonInterface $now): void
    {
        $query->whereIn('posts.status', [PostStatusEnum::Published, PostStatusEnum::Scheduled])
            ->tap(fn (Builder $live) => $this->whereLiveAt($live, $now));
    }
}
