<?php

namespace Tagler\Modules\Theme\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeRevision;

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
