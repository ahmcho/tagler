<?php

namespace App\Modules\Blog\Repositories;

use App\Modules\Blog\Enums\PostStatusEnum;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Settings\Support\LocalDateFormatter;
use Carbon\CarbonInterface;
use Crud\Repositories\EloquentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PostRepository extends EloquentRepository implements PostRepositoryContract
{
    public function __construct(Post $model)
    {
        parent::__construct($model);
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

    public function livePage(string $locale, CarbonInterface $now, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->whereHas('translations', fn (Builder $translations) => $translations
                ->where('locale', $locale)
                ->where('field', 'slug'))
            ->tap(fn (Builder $query) => $this->whereStatusIsLive($query, $now))
            ->with(['translations', 'cover', 'author:id,name'])
            ->orderByRaw('posts.publish_date DESC NULLS LAST, posts.publish_time DESC NULLS LAST')
            ->orderByDesc('posts.id')
            ->paginate($perPage, ['posts.*'], 'page', $page);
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
     * @param  Builder<Post>  $query
     */
    protected function whereStatusIsLive(Builder $query, CarbonInterface $now): void
    {
        $query->whereIn('posts.status', [PostStatusEnum::Published, PostStatusEnum::Scheduled])
            ->tap(fn (Builder $live) => $this->whereLiveAt($live, $now));
    }
}
