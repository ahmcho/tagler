<?php

namespace App\Modules\Theme\Repositories\Contracts;

use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Models\ThemeRevision;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Database\Eloquent\Collection;

interface ThemeRevisionRepositoryContract extends EloquentRepositoryContract
{
    /**
     * The revision when it belongs to the theme, otherwise null.
     */
    public function findForTheme(Theme $theme, int $revisionId): ?ThemeRevision;

    /**
     * The revisions of a theme, newest first, with their users and without snapshots.
     *
     * @return Collection<int, ThemeRevision>
     */
    public function forTheme(Theme $theme): Collection;

    /**
     * Deletes all but the newest revisions of the theme.
     */
    public function pruneForTheme(Theme $theme, int $keep): void;
}
