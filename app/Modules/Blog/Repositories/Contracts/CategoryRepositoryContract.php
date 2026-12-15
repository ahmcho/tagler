<?php

namespace App\Modules\Blog\Repositories\Contracts;

use App\Modules\Blog\Models\Category;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CategoryRepositoryContract extends EloquentRepositoryContract
{
    /**
     * One page of categories whose default-locale name contains the term, with their translations loaded.
     *
     * @return LengthAwarePaginator<int, Category>
     */
    public function search(string $term): LengthAwarePaginator;

    /**
     * Whether another category already uses this slug in this locale.
     */
    public function slugIsTaken(string $locale, string $slug, ?int $ignoreCategoryId = null): bool;

    /**
     * The category that holds this slug in this locale, with its translations, or null.
     */
    public function findBySlug(string $locale, string $slug): ?Category;
}
