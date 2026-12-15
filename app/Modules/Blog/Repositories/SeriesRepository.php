<?php

namespace App\Modules\Blog\Repositories;

use App\Modules\Blog\Models\Series;
use App\Modules\Blog\Repositories\Contracts\SeriesRepositoryContract;
use App\Modules\Pages\Enums\LocaleEnum;
use Crud\Repositories\EloquentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SeriesRepository extends EloquentRepository implements SeriesRepositoryContract
{
    public function __construct(Series $model)
    {
        parent::__construct($model);
    }

    public function search(string $term): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->addTitleCondition($query, $term))
            ->with('translations')
            ->orderByDesc('id')
            ->paginate(20);
    }

    /**
     * Matches the default-locale title, case-insensitive.
     *
     * @param  Builder<Series>  $query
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
}
