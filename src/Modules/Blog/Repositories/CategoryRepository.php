<?php

namespace Tagler\Modules\Blog\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Blog\Concerns\HasImportWrites;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class CategoryRepository extends EloquentRepository implements CategoryRepositoryContract
{
    use HasImportWrites;

    public function __construct(Category $model)
    {
        parent::__construct($model);
    }

    public function search(string $term, ?Category $exceptBranchOf = null): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->addNameCondition($query, $term))
            ->when($exceptBranchOf !== null, fn (Builder $query) => $query
                ->whereNotBetween('_lft', [$exceptBranchOf?->_lft, $exceptBranchOf?->_rgt]))
            ->with(['translations', 'ancestors.translations'])
            ->orderBy('_lft')
            ->paginate(20);
    }

    public function tree(string $name = ''): Collection
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->addNameCondition($query, $name))
            ->with(['translations', 'ancestors.translations'])
            ->withCount('posts')
            ->orderBy('_lft')
            ->get();
    }

    public function isInBranch(Category $category, int $categoryId): bool
    {
        return $this->model->newQuery()
            ->whereBetween('_lft', [$category->_lft, $category->_rgt])
            ->whereKey($categoryId)
            ->exists();
    }

    public function hasChildren(Category $category): bool
    {
        return $category->children()->exists();
    }

    public function saveTree(array $nodes): void
    {
        $this->model->newQuery()->rebuildTree($nodes);
    }

    public function saveRightBound(int $categoryId, int $right): void
    {
        $this->model->newQuery()->toBase()->where('id', $categoryId)->update(['_rgt' => $right]);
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
