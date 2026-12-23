<?php

namespace Tagler\Modules\Blog\Services\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;
use Tagler\Modules\Blog\Models\Category;

interface CategoryServiceContract extends BaseCrudServiceContract
{
    /**
     * @param  array<string, mixed>  $payload  Validated input: a name and a slug per locale, and `parent_id`
     */
    public function create(array $payload): Model;

    /**
     * @param  array<string, mixed>  $payload  Validated input: a name and a slug per locale. Without a `parent_id` key
     *                                         the category stays where it is.
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * Whether another category already uses this slug in this locale.
     */
    public function slugIsTaken(string $locale, string $slug, ?int $ignoreCategoryId = null): bool;

    /**
     * Every category whose default-locale name contains the text, in tree order. The list has no pages, because a tree cannot be cut.
     *
     * @return Collection<int, Category>
     */
    public function tree(string $name = ''): Collection;

    /**
     * The categories that can be the parent of `$category`: all except itself and its descendants.
     *
     * @return LengthAwarePaginator<int, Category>
     */
    public function searchParents(string $term, ?Category $category = null): LengthAwarePaginator;

    /**
     * Whether `$parentId` is the category itself or one of its descendants, so it cannot be its parent.
     */
    public function isInBranch(Category $category, int $parentId): bool;

    /**
     * Saves the whole tree. The list holds every category once, and each parent comes before its children.
     *
     * @param  list<array{id: int, parent_id: int|null}>  $nodes
     */
    public function reorder(array $nodes): void;
}
