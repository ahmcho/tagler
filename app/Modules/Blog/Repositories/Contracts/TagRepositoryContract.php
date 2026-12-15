<?php

namespace App\Modules\Blog\Repositories\Contracts;

use App\Modules\Blog\Models\Tag;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TagRepositoryContract extends EloquentRepositoryContract
{
    /**
     * One page of tags whose default-locale name contains the term, with their translations loaded.
     *
     * @return LengthAwarePaginator<int, Tag>
     */
    public function search(string $term): LengthAwarePaginator;

    /**
     * Whether another tag already uses this slug in this locale.
     */
    public function slugIsTaken(string $locale, string $slug, ?int $ignoreTagId = null): bool;

    /**
     * The tag that holds this slug in this locale, with its translations, or null.
     */
    public function findBySlug(string $locale, string $slug): ?Tag;
}
