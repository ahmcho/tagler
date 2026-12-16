<?php

namespace App\Modules\Theme\Repositories\Contracts;

use App\Modules\Theme\Models\ThemeSource;
use App\Modules\Theme\Models\ThemeSourceRevision;
use Crud\Repositories\Contracts\EloquentRepositoryContract;

interface ThemeSourceRevisionRepositoryContract extends EloquentRepositoryContract
{
    /**
     * The revision when it belongs to the source, otherwise null.
     */
    public function findForSource(ThemeSource $source, int $revisionId): ?ThemeSourceRevision;

    /**
     * Deletes all but the newest revisions of the source.
     */
    public function pruneForSource(ThemeSource $source, int $keep): void;
}
