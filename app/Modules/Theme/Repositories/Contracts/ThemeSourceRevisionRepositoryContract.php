<?php

namespace App\Modules\Theme\Repositories\Contracts;

use App\Modules\Theme\Models\ThemeSource;
use App\Modules\Theme\Models\ThemeSourceRevision;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Database\Eloquent\Collection;

interface ThemeSourceRevisionRepositoryContract extends EloquentRepositoryContract
{
    /**
     * The revision when it belongs to the source, otherwise null.
     */
    public function findForSource(ThemeSource $source, int $revisionId): ?ThemeSourceRevision;

    /**
     * Deletes all but the newest revisions of the source.
     */
    /**
     * The revisions of a source, newest first, with their users.
     *
     * @return Collection<int, ThemeSourceRevision>
     */
    public function forSource(ThemeSource $source): Collection;

    public function pruneForSource(ThemeSource $source, int $keep): void;
}
