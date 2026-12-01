<?php

namespace App\Modules\Theme\Repositories;

use App\Modules\Theme\Models\ThemeHistory;
use App\Modules\Theme\Repositories\Contracts\ThemeHistoryRepositoryContract;
use Crud\Repositories\EloquentRepository;
use Illuminate\Database\Eloquent\Collection;

class ThemeHistoryRepository extends EloquentRepository implements ThemeHistoryRepositoryContract
{
    public function __construct(ThemeHistory $model)
    {
        parent::__construct($model);
    }

    /**
     * @return Collection<int, ThemeHistory>
     */
    public function latestForTheme(string $slug, int $limit): Collection
    {
        return $this->model->newQuery()
            ->where('theme_slug', $slug)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
