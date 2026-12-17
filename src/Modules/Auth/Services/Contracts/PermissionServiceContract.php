<?php

namespace Tagler\Modules\Auth\Services\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;

interface PermissionServiceContract extends BaseCrudServiceContract
{
    /**
     * Permissions whose name contains the term, for the async search select.
     *
     * @return LengthAwarePaginator<int, Model>
     */
    public function search(string $term): LengthAwarePaginator;
}
