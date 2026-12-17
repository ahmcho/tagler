<?php

namespace Tagler\Modules\Pages\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tagler\Modules\Pages\Repositories\Contracts\PageRevisionRepositoryContract;

class PageRevisionRepository extends EloquentRepository implements PageRevisionRepositoryContract
{
    public function __construct(PageRevision $model)
    {
        parent::__construct($model);
    }

    /**
     * @return Collection<int, PageRevision>
     */
    public function latestForPage(Page $page, int $limit): Collection
    {
        return $this->model->newQuery()
            ->where('page_id', $page->id)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function findForPage(Page $page, int $revisionId): ?PageRevision
    {
        return $this->model->newQuery()
            ->where('page_id', $page->id)
            ->whereKey($revisionId)
            ->first();
    }

    public function pruneForPage(Page $page, int $keep): void
    {
        $keptIds = $this->model->newQuery()
            ->where('page_id', $page->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($keep)
            ->pluck('id');

        $this->model->newQuery()
            ->where('page_id', $page->id)
            ->whereNotIn('id', $keptIds)
            ->delete();
    }
}
