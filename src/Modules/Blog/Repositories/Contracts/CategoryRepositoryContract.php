<?php

namespace Tagler\Modules\Blog\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Blog\Models\Category;

interface CategoryRepositoryContract extends EloquentRepositoryContract, ImportableRepositoryContract
{
    /**
     * One page of categories whose default-locale name contains the term, in tree order, with their translations and
     * ancestors loaded. The branch of `$exceptBranchOf` (the category and its descendants) is left out.
     *
     * @return LengthAwarePaginator<int, Category>
     */
    public function search(string $term, ?Category $exceptBranchOf = null): LengthAwarePaginator;

    /**
     * Every category whose default-locale name contains the text, in tree order, with its translations, ancestors and post count.
     *
     * @return Collection<int, Category>
     */
    public function tree(string $name = ''): Collection;

    /**
     * Whether the id is the category itself or one of its descendants.
     */
    public function isInBranch(Category $category, int $categoryId): bool;

    public function hasChildren(Category $category): bool;

    /**
     * Saves the order and the parents of the whole tree.
     *
     * @param  list<array<string, mixed>>  $nodes  nested `{id, children}` nodes that hold every category once
     */
    public function saveTree(array $nodes): void;

    /**
     * Whether another category already uses this slug in this locale.
     */
    public function slugIsTaken(string $locale, string $slug, ?int $ignoreCategoryId = null): bool;

    /**
     * The category that holds this slug in this locale, with its translations, or null.
     */
    public function findBySlug(string $locale, string $slug): ?Category;

    /**
     * Sets the right bound of an imported category, which is known only after its children are saved.
     */
    public function saveRightBound(int $categoryId, int $right): void;
}
