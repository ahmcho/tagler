<?php

namespace App\Modules\Theme\Repositories;

use App\Modules\Theme\Models\ThemeSource;
use App\Modules\Theme\Models\ThemeSourceRevision;
use App\Modules\Theme\Repositories\Contracts\ThemeSourceRevisionRepositoryContract;
use Crud\Repositories\EloquentRepository;
use Illuminate\Database\Eloquent\Collection;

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
