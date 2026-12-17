<?php

namespace Tagler\Modules\Theme\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;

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
