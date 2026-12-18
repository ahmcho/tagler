<?php

namespace Tagler\Modules\Blog\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\SeriesRepositoryContract;
use Tagler\Modules\Blog\Services\Contracts\SeriesServiceContract;
use Tagler\Modules\Blog\Support\PublicPostCache;

/**
 * Series titles and the reading order of their parts.
 */
class SeriesService extends BaseCrudService implements SeriesServiceContract
{
    public function __construct(
        SeriesRepositoryContract $repository,
        private readonly PostRepositoryContract $postRepository,
        private readonly PublicPostCache $cache,
    ) {
        parent::__construct($repository);
    }

    public function create(array $payload): Model
    {
        return DB::transaction(function () use ($payload): Model {
            /** @var Series $series */
            $series = $this->repository->create([]);
            $series->syncTranslations($this->titles($payload));

            return $series;
        });
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        /** @var Series $series */
        $series = $this->repository->findById($modelOrModelId);
        $series->syncTranslations($this->titles($payload));
        $series->touch();

        return $series;
    }

    /**
     * The parts stay as posts outside any series.
     */
    public function delete(int|Model $modelOrModelId): bool
    {
        /** @var Series $series */
        $series = $modelOrModelId instanceof Model ? $modelOrModelId : $this->repository->findById($modelOrModelId);

        return DB::transaction(function () use ($series): bool {
            $this->postRepository->detachSeries($series->id);
            $this->cache->flushAll();

            return $this->repository->deleteById($series);
        });
    }

    public function parts(Series $series): Collection
    {
        return $this->postRepository->seriesParts($series->id)->load('translations');
    }

    public function reorder(Series $series, array $postIds): void
    {
        $partIds = $this->postRepository->seriesParts($series->id)->modelKeys();

        if (count($postIds) !== count($partIds) || array_diff($partIds, $postIds) !== []) {
            throw ValidationException::withMessages(['ids' => __('blog.errors.reorder_mismatch')]);
        }

        DB::transaction(fn () => $this->postRepository->savePositions(
            array_combine($postIds, range(1, count($postIds))),
        ));

        $this->cache->flushAll();
    }

    /**
     * Every locale gets its title. A blank title removes that locale.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, array{title: string|null}>
     */
    private function titles(array $payload): array
    {
        /** @var array<string, array<string, string|null>|null> $translations */
        $translations = $payload['translations'];

        return collect($translations)
            ->map(fn (?array $translation): array => ['title' => $translation['title'] ?? null])
            ->all();
    }
}
