<?php

namespace Tagler\Modules\Theme\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeSourceRevisionRepositoryContract;

class ThemeSourceRevisionRepository extends EloquentRepository implements ThemeSourceRevisionRepositoryContract
{
    public function __construct(ThemeSourceRevision $model)
    {
        parent::__construct($model);
    }

    public function findForSource(ThemeSource $source, int $revisionId): ?ThemeSourceRevision
    {
        return $this->model->newQuery()
            ->where('theme_source_id', $source->id)
            ->whereKey($revisionId)
            ->first();
    }

    /**
     * @return Collection<int, ThemeSourceRevision>
     */
    public function forSource(ThemeSource $source): Collection
    {
        return $this->model->newQuery()
            ->with('user:id,name')
            ->where('theme_source_id', $source->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'theme_source_id', 'user_id', 'created_at']);
    }

    public function pruneForSource(ThemeSource $source, int $keep): void
    {
        $keptIds = $this->model->newQuery()
            ->where('theme_source_id', $source->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($keep)
            ->pluck('id');

        $this->model->newQuery()
            ->where('theme_source_id', $source->id)
            ->whereNotIn('id', $keptIds)
            ->delete();
    }
}
