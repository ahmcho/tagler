<?php

namespace App\Modules\Blog\Services\Contracts;

use Crud\Services\Contracts\BaseCrudServiceContract;
use Illuminate\Database\Eloquent\Model;

interface CategoryServiceContract extends BaseCrudServiceContract
{
    /**
     * @param  array<string, mixed>  $payload  Validated input: a name and a slug per locale
     */
    public function create(array $payload): Model;

    /**
     * @param  array<string, mixed>  $payload  Validated input: a name and a slug per locale
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * Whether another category already uses this slug in this locale.
     */
    public function slugIsTaken(string $locale, string $slug, ?int $ignoreCategoryId = null): bool;
}
