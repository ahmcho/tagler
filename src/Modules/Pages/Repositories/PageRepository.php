<?php

namespace Tagler\Modules\Pages\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Repositories\Contracts\PageRepositoryContract;
use Tagler\Modules\Pages\Support\PagePath;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

class PageRepository extends EloquentRepository implements PageRepositoryContract
{
    public function __construct(Page $model)
    {
        parent::__construct($model);
    }

    /**
     * Translations and meta have no foreign key to the page, and a mass delete runs no model events, so their rows
     * are deleted here. Revisions go by foreign key.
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

            return parent::deleteByIds($ids);
        });
    }

    public function findOptional(int $id): ?Page
    {
        return $this->model->newQuery()->find($id);
    }

    public function findHomepage(): ?Page
    {
        return $this->model->newQuery()->where('is_homepage', true)->with('translations')->first();
    }

    public function usingLayout(string $layout): Collection
    {
        return $this->model->newQuery()->where('layout', $layout)->with('translations')->orderBy('id')->get();
    }

    public function findByLocalizedPath(string $locale, PagePath $path): ?Page
    {
        return $this->model->newQuery()
            ->whereHas('translations', fn (Builder $translations) => $translations
                ->where('locale', $locale)
                ->where('field', 'path')
                ->where('value', $path->value))
            ->with('translations')
            ->first();
    }

    public function pathIsTaken(string $locale, string $path, ?int $ignorePageId = null): bool
    {
        return $this->model->newQuery()
            ->whereHas('translations', fn (Builder $translations) => $translations
                ->where('locale', $locale)
                ->where('field', 'path')
                ->where('value', $path))
            ->when($ignorePageId !== null, fn (Builder $query) => $query->whereKeyNot($ignorePageId))
            ->exists();
    }

    public function countLiveByLocalizedPaths(string $locale, array $paths, CarbonInterface $now): int
    {
        if ($paths === []) {
            return 0;
        }

        return $this->model->newQuery()
            ->whereHas('translations', fn (Builder $translations) => $translations
                ->where('locale', $locale)
                ->where('field', 'path')
                ->whereIn('value', $paths))
            ->whereIn('status', [PageStatusEnum::Published, PageStatusEnum::Scheduled])
            ->tap(fn (Builder $query) => $this->whereLiveAt($query, $now))
            ->count();
    }

    /**
     * @return Collection<int, Page>
     */
    public function childrenOf(Page $page): Collection
    {
        return $this->model->newQuery()->where('parent_id', $page->id)->get();
    }

    public function haveChildrenOutside(array $ids): bool
    {
        return $this->model->newQuery()->whereIn('parent_id', $ids)->whereKeyNot($ids)->exists();
    }

    /**
     * @return Collection<int, Page>
     */
    public function liveChildrenOf(Page $page, string $locale, CarbonInterface $now): Collection
    {
        return $this->model->newQuery()
            ->where('parent_id', $page->id)
            ->whereIn('status', [PageStatusEnum::Published, PageStatusEnum::Scheduled])
            ->whereHas('translations', fn (Builder $translations) => $translations->where('locale', $locale)->where('field', 'slug'))
            ->tap(fn (Builder $query) => $this->whereLiveAt($query, $now))
            ->with('translations')
            ->get();
    }

    /**
     * @return Collection<int, Page>
     */
    public function liveInLocale(string $locale, CarbonInterface $now): Collection
    {
        return $this->model->newQuery()
            ->whereIn('status', [PageStatusEnum::Published, PageStatusEnum::Scheduled])
            ->whereHas('translations', fn (Builder $translations) => $translations->where('locale', $locale)->where('field', 'slug'))
            ->tap(fn (Builder $query) => $this->whereLiveAt($query, $now))
            ->with('translations')
            ->get();
    }

    /**
     * @return Collection<int, Page>
     */
    public function dueScheduledPages(CarbonInterface $now): Collection
    {
        return $this->model->newQuery()
            ->where('status', PageStatusEnum::Scheduled)
            ->tap(fn (Builder $query) => $this->whereLiveAt($query, $now))
            ->get();
    }

    /**
     * @param  Builder<Page>  $query
     */
    protected function addStatusCondition(Builder $query, mixed $status): void
    {
        if (! filled($status)) {
            return;
        }

        $query->where('pages.status', $status);
    }

    /**
     * Live means the same as `Page::isLive()`: a published or scheduled page whose publish time has passed.
     *
     * @param  Builder<Page>  $query
     */
    protected function addLiveCondition(Builder $query, mixed $live): void
    {
        if (! in_array($live, ['1', '0'], true)) {
            return;
        }

        $now = LocalDateFormatter::now();
        $isLive = fn (Builder $pages) => $this->whereStatusIsLive($pages, $now);

        if ($live === '1') {
            $query->where($isLive);

            return;
        }

        $query->whereNot($isLive);
    }

    /**
     * @param  Builder<Page>  $query
     */
    protected function addHomepageCondition(Builder $query, mixed $homepage): void
    {
        if (! in_array($homepage, ['1', '0'], true)) {
            return;
        }

        $query->where('pages.is_homepage', $homepage === '1');
    }

    /**
     * The range is `from,to` (`YYYY-MM-DD`), both inclusive. Pages without a publish date have
     * no date to match, so they drop out.
     *
     * @param  Builder<Page>  $query
     */
    protected function addPublishDateCondition(Builder $query, mixed $range): void
    {
        if (! is_string($range) || substr_count($range, ',') !== 1) {
            return;
        }

        [$from, $to] = explode(',', $range);

        $query->whereDate('pages.publish_date', '>=', $from)
            ->whereDate('pages.publish_date', '<=', $to);
    }

    /**
     * @param  Builder<Page>  $query
     */
    protected function addTitleCondition(Builder $query, mixed $title): void
    {
        $this->whereDefaultLocaleTranslationLike($query, 'title', $title);
    }

    /**
     * @param  Builder<Page>  $query
     */
    protected function addSubtitleCondition(Builder $query, mixed $subtitle): void
    {
        $this->whereDefaultLocaleTranslationLike($query, 'subtitle', $subtitle);
    }

    /**
     * @param  Builder<Page>  $query
     */
    protected function addSlugCondition(Builder $query, mixed $slug): void
    {
        $this->whereDefaultLocaleTranslationLike($query, 'slug', $slug);
    }

    /**
     * Stored paths have no leading slash, so `/about` and `about` match the same page.
     *
     * @param  Builder<Page>  $query
     */
    protected function addPathCondition(Builder $query, mixed $path): void
    {
        $this->whereDefaultLocaleTranslationLike($query, 'path', ltrim(trim((string) $path), '/'));
    }

    /**
     * Sorts by the title in the default locale. Pages with no title in that locale sort first.
     *
     * @param  Builder<Page>  $query
     */
    protected function addTitleSorting(Builder $query, string $direction): void
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $query->orderByRaw(
            "(select value from model_translations where model_translations.translatable_type = ? and model_translations.translatable_id = pages.id and model_translations.locale = ? and model_translations.field = 'title' limit 1) ".$direction,
            [$this->model->getMorphClass(), LocaleEnum::default()],
        );
    }

    /**
     * A page with no publish date is live at once. Otherwise its date and time
     * (time defaults to midnight) must not be after `$now`, the same rule as `Page::publishAt()`.
     *
     * @param  Builder<Page>  $query
     */
    private function whereLiveAt(Builder $query, CarbonInterface $now): void
    {
        $query->where(fn (Builder $live) => $live
            ->whereNull('publish_date')
            ->orWhereRaw("(publish_date + COALESCE(publish_time, time '00:00')) <= ?", [$now->format('Y-m-d H:i:s')]));
    }

    /**
     * @param  Builder<Page>  $query
     */
    private function whereStatusIsLive(Builder $query, CarbonInterface $now): void
    {
        $query->whereIn('pages.status', [PageStatusEnum::Published, PageStatusEnum::Scheduled])
            ->tap(fn (Builder $live) => $this->whereLiveAt($live, $now));
    }

    /**
     * Matches the default locale only, the locale the list shows. Case-insensitive.
     *
     * @param  Builder<Page>  $query
     */
    private function whereDefaultLocaleTranslationLike(Builder $query, string $field, mixed $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->whereHas('translations', fn (Builder $translations) => $translations
            ->where('locale', LocaleEnum::default())
            ->where('field', $field)
            ->whereLike('value', "%{$term}%"));
    }
}
