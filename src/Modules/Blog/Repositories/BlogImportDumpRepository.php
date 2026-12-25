<?php

namespace Tagler\Modules\Blog\Repositories;

use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Models\BlogImportDump;
use Tagler\Modules\Blog\Repositories\Contracts\BlogImportDumpRepositoryContract;

class BlogImportDumpRepository extends EloquentRepository implements BlogImportDumpRepositoryContract
{
    public function __construct(BlogImportDump $model)
    {
        parent::__construct($model);
    }

    public function findBySource(BlogImportSourceEnum $source): ?BlogImportDump
    {
        return $this->model->newQuery()->where('source', $source)->first();
    }

    public function findByDatabase(string $database): ?BlogImportDump
    {
        return $this->model->newQuery()->where('database', $database)->first();
    }
}
