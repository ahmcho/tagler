<?php

namespace App\Modules\Blog\Services;

use App\Modules\Blog\Models\Tag;
use App\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use App\Modules\Blog\Services\Contracts\TagServiceContract;
use App\Modules\Blog\Support\PublicPostCache;
use Crud\Services\BaseCrudService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tag names and slugs. Posts keep their other tags when one is deleted.
 */
class TagService extends BaseCrudService implements TagServiceContract
{
    public function __construct(
        TagRepositoryContract $repository,
        private readonly PublicPostCache $cache,
    ) {
        parent::__construct($repository);
    }

    public function create(array $payload): Model
    {
        return DB::transaction(function () use ($payload): Model {
            /** @var Tag $tag */
            $tag = $this->repository->create([]);
            $tag->syncTranslations($this->namesAndSlugs($payload));

            return $tag;
        });
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        /** @var Tag $tag */
        $tag = $this->repository->findById($modelOrModelId);
        $tag->syncTranslations($this->namesAndSlugs($payload));
        $tag->touch();

        return $tag;
    }

    /**
     * The pivot rows go with the tag, without model events, so the post cache is cleared here.
     */
    public function delete(int|Model $modelOrModelId): bool
    {
        $deleted = parent::delete($modelOrModelId);
        $this->cache->flushAll();

        return $deleted;
    }

    public function slugIsTaken(string $locale, string $slug, ?int $ignoreTagId = null): bool
    {
        return $this->repository->slugIsTaken($locale, $slug, $ignoreTagId);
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
