<?php

namespace Tagler\Modules\Blog\Repositories\Contracts;

use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Models\BlogImportDump;

interface BlogImportDumpRepositoryContract extends EloquentRepositoryContract
{
    public function findBySource(BlogImportSourceEnum $source): ?BlogImportDump;

    public function findByDatabase(string $database): ?BlogImportDump;
}
