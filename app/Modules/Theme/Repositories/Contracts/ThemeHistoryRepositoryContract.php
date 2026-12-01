<?php

namespace App\Modules\Theme\Repositories\Contracts;

use App\Modules\Theme\Models\ThemeHistory;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Database\Eloquent\Collection;

interface ThemeHistoryRepositoryContract extends EloquentRepositoryContract
{
    /**
     * The newest history entries of a theme, newest first, with the user who made each change.
     *
     * @return Collection<int, ThemeHistory>
     */
    public function latestForTheme(string $slug, int $limit): Collection;
}
