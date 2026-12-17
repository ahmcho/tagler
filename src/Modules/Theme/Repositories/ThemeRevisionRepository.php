<?php

namespace Tagler\Modules\Theme\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeRevision;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeRevisionRepositoryContract;

class ThemeRevisionRepository extends EloquentRepository implements ThemeRevisionRepositoryContract
{
    public function __construct(ThemeRevision $model)
    {
        parent::__construct($model);
    }

    public function findForTheme(Theme $theme, int $revisionId): ?ThemeRevision
    {
        return $this->model->newQuery()
            ->where('theme_id', $theme->id)
            ->whereKey($revisionId)
            ->first();
    }

    /**
     * @return Collection<int, ThemeRevision>
     */
    public function forTheme(Theme $theme): Collection
    {
        return $this->model->newQuery()
            ->with('user:id,name')
            ->where('theme_id', $theme->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'theme_id', 'user_id', 'created_at', 'snapshot->version as version']);
    }

    public function pruneForTheme(Theme $theme, int $keep): void
    {
        $keptIds = $this->model->newQuery()
            ->where('theme_id', $theme->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($keep)
            ->pluck('id');

        $this->model->newQuery()
            ->where('theme_id', $theme->id)
            ->whereNotIn('id', $keptIds)
            ->delete();
    }
}
