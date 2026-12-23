<?php

namespace Tagler\Modules\Blog\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tagler\Crud\Exceptions\ModelHasRelationsException;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use Tagler\Modules\Blog\Services\Contracts\CategoryServiceContract;
use Tagler\Modules\Blog\Support\PublicPostCache;

/**
 * Category names, slugs and their tree. Posts keep their other categories when one is deleted.
 */
class CategoryService extends BaseCrudService implements CategoryServiceContract
{
    public function __construct(
        private readonly CategoryRepositoryContract $categoryRepository,
        private readonly PublicPostCache $cache,
    ) {
        parent::__construct($categoryRepository);
    }

    public function create(array $payload): Model
    {
        return DB::transaction(function () use ($payload): Model {
            /** @var Category $category */
            $category = $this->repository->create(['parent_id' => $payload['parent_id'] ?? null]);
            $category->syncTranslations($this->namesAndSlugs($payload));

            return $category;
        });
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        return DB::transaction(function () use ($modelOrModelId, $payload): Model {
            /** @var Category $category */
            $category = $this->repository->findById($modelOrModelId);

            if (array_key_exists('parent_id', $payload)) {
                $this->repository->update($category, ['parent_id' => $payload['parent_id']]);
            }

            $category->syncTranslations($this->namesAndSlugs($payload));
            $category->touch();

            return $category;
        });
    }

    /**
     * A category with children stays, because the nested set would delete the whole branch without model events. The
     * pivot rows go with the category, without model events, so the post cache is cleared here.
     */
    public function delete(int|Model $modelOrModelId): bool
    {
        /** @var Category $category */
        $category = $this->repository->findById($modelOrModelId);

        if ($this->categoryRepository->hasChildren($category)) {
            throw new ModelHasRelationsException(__('blog.errors.category_has_children'));
        }

        $deleted = parent::delete($category);
        $this->cache->flushAll();

        return $deleted;
    }

    public function slugIsTaken(string $locale, string $slug, ?int $ignoreCategoryId = null): bool
    {
        return $this->categoryRepository->slugIsTaken($locale, $slug, $ignoreCategoryId);
    }

    public function tree(string $name = ''): Collection
    {
        return $this->categoryRepository->tree($name);
    }

    public function searchParents(string $term, ?Category $category = null): LengthAwarePaginator
    {
        return $this->categoryRepository->search($term, $category);
    }

    public function isInBranch(Category $category, int $parentId): bool
    {
        return $this->categoryRepository->isInBranch($category, $parentId);
    }

    public function reorder(array $nodes): void
    {
        DB::transaction(function () use ($nodes): void {
            $this->checkHoldsEveryCategory($nodes);
            $this->categoryRepository->saveTree($this->nest($nodes));
        });
    }

    /**
     * A category that another user added or deleted in the meantime makes the list outdated.
     *
     * @param  list<array{id: int, parent_id: int|null}>  $nodes
     */
    private function checkHoldsEveryCategory(array $nodes): void
    {
        $ids = array_column($nodes, 'id');
        $savedIds = $this->repository->pluck('id');

        if (count($ids) !== count($savedIds) || array_diff($savedIds, $ids) !== []) {
            throw ValidationException::withMessages(['nodes' => __('blog.errors.category_tree_mismatch')]);
        }
    }

    /**
     * Turns the flat list into nested nodes. A parent must come before its children, so the list cannot hold a cycle.
     *
     * @param  list<array{id: int, parent_id: int|null}>  $nodes
     * @return list<array<string, mixed>>
     */
    private function nest(array $nodes): array
    {
        $seen = [];
        $childrenOf = [];

        foreach ($nodes as ['id' => $id, 'parent_id' => $parentId]) {
            if ($parentId !== null && ! isset($seen[$parentId])) {
                throw ValidationException::withMessages(['nodes' => __('blog.errors.category_tree_mismatch')]);
            }

            $seen[$id] = true;
            $childrenOf[$parentId ?? 0][] = $id;
        }

        return $this->branchesOf(0, $childrenOf);
    }

    /**
     * @param  array<int, list<int>>  $childrenOf  child ids by parent id, with the roots under 0
     * @return list<array<string, mixed>>
     */
    private function branchesOf(int $parentId, array $childrenOf): array
    {
        return array_map(
            fn (int $id): array => ['id' => $id, 'children' => $this->branchesOf($id, $childrenOf)],
            $childrenOf[$parentId] ?? [],
        );
    }

    /**
     * Every locale gets its name and slug. A blank name or slug removes that locale.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, array{name: string|null, slug: string|null}>
     */
    private function namesAndSlugs(array $payload): array
    {
        /** @var array<string, array<string, string|null>|null> $translations */
        $translations = $payload['translations'];

        return collect($translations)
            ->map(fn (?array $translation): array => [
                'name' => $translation['name'] ?? null,
                'slug' => $translation['slug'] ?? null,
            ])
            ->all();
    }
}
