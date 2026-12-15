<?php

namespace App\Modules\Blog\Repositories;

use App\Modules\Blog\Models\Category;
use App\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use App\Modules\Pages\Enums\LocaleEnum;
use Crud\Repositories\EloquentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CategoryRepository extends EloquentRepository implements CategoryRepositoryContract
{
    public function __construct(Category $model)
    {
        parent::__construct($model);
    }

    public function search(string $term): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->addNameCondition($query, $term))
            ->with('translations')
            ->orderByDesc('id')
            ->paginate(20);
    }

    public function slugIsTaken(string $locale, string $slug, ?int $ignoreCategoryId = null): bool
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->whereSlug($query, $locale, $slug))
            ->when($ignoreCategoryId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreCategoryId))
            ->exists();
    }

    public function findBySlug(string $locale, string $slug): ?Category
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->whereSlug($query, $locale, $slug))
            ->with('translations')
            ->first();
    }

    /**
     * The admin list shows how many posts each category has.
     *
     * @param  Builder<Category>  $query
     * @param  array<string, mixed>  $params
     */
    protected function customizeQuery(Builder $query, array $params): void
    {
        $query->withCount('posts');
    }

    /**
     * Matches the default-locale name, case-insensitive.
     *
     * @param  Builder<Category>  $query
     */
    protected function addNameCondition(Builder $query, mixed $name): void
    {
        $name = trim((string) $name);

        if ($name === '') {
            return;
        }

        $query->whereHas('translations', fn (Builder $translations) => $translations
            ->where('locale', LocaleEnum::default())
            ->where('field', 'name')
            ->whereLike('value', "%{$name}%"));
    }

    /**
     * @param  Builder<Category>  $query
     */
    private function whereSlug(Builder $query, string $locale, string $slug): void
    {
        $query->whereHas('translations', fn (Builder $translations) => $translations
            ->where('locale', $locale)
            ->where('field', 'slug')
            ->where('value', $slug));
    }
}
