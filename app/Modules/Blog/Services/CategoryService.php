<?php

namespace App\Modules\Blog\Services;

use App\Modules\Blog\Models\Category;
use App\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use App\Modules\Blog\Services\Contracts\CategoryServiceContract;
use App\Modules\Blog\Support\PublicPostCache;
use Crud\Services\BaseCrudService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Category names and slugs. Posts keep their other categories when one is deleted.
 */
class CategoryService extends BaseCrudService implements CategoryServiceContract
{
    public function __construct(
        CategoryRepositoryContract $repository,
        private readonly PublicPostCache $cache,
    ) {
        parent::__construct($repository);
    }

    public function create(array $payload): Model
    {
        return DB::transaction(function () use ($payload): Model {
            /** @var Category $category */
            $category = $this->repository->create([]);
            $category->syncTranslations($this->namesAndSlugs($payload));

            return $category;
        });
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        /** @var Category $category */
        $category = $this->repository->findById($modelOrModelId);
        $category->syncTranslations($this->namesAndSlugs($payload));
        $category->touch();

        return $category;
    }

    /**
     * The pivot rows go with the category, without model events, so the post cache is cleared here.
     */
    public function delete(int|Model $modelOrModelId): bool
    {
        $deleted = parent::delete($modelOrModelId);
        $this->cache->flushAll();

        return $deleted;
    }

    public function slugIsTaken(string $locale, string $slug, ?int $ignoreCategoryId = null): bool
    {
        return $this->repository->slugIsTaken($locale, $slug, $ignoreCategoryId);
    }

    /**
     * Every locale gets its name and slug. A blank name or slug removes that locale.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, array{name: string|null, slug: string|null}>
     */
    private function namesAndSlugs(array $payload): array
    {
        return collect($payload['translations'])
            ->map(fn (?array $translation): array => [
                'name' => $translation['name'] ?? null,
                'slug' => $translation['slug'] ?? null,
            ])
            ->all();
    }
}
