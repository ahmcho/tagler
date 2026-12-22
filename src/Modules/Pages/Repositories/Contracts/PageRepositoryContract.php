<?php

namespace Tagler\Modules\Pages\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Support\PagePath;

interface PageRepositoryContract extends EloquentRepositoryContract
{
    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, Page>
     */
    public function findByIds(array $ids): Collection;

    public function findOptional(int $id): ?Page;

    public function findHomepage(): ?Page;

    /**
     * The pages that pick this theme layout by name, with their translations loaded.
     *
     * @return Collection<int, Page>
     */
    public function usingLayout(string $layout): Collection;

    /**
     * The page that has this path in this locale, with its translations loaded.
     */
    public function findByLocalizedPath(string $locale, PagePath $path): ?Page;

    /**
     * Whether another page already uses this path in this locale.
     */
    public function pathIsTaken(string $locale, string $path, ?int $ignorePageId = null): bool;

    /**
     * How many of the given paths, in this locale, belong to a page that is live at the given moment.
     *
     * @param  list<string>  $paths
     */
    public function countLiveByLocalizedPaths(string $locale, array $paths, CarbonInterface $now): int;

    /**
     * @return Collection<int, Page>
     */
    public function childrenOf(Page $page): Collection;

    /**
     * Whether any of these pages has a child that is not one of them.
     *
     * @param  array<int, int>  $ids
     */
    public function haveChildrenOutside(array $ids): bool;

    /**
     * The live children of a page that have a translation in this locale, with their translations loaded.
     *
     * @return Collection<int, Page>
     */
    public function liveChildrenOf(Page $page, string $locale, CarbonInterface $now): Collection;

    /**
     * Every live page that has a translation in this locale, with its translations loaded.
     *
     * @return Collection<int, Page>
     */
    public function liveInLocale(string $locale, CarbonInterface $now): Collection;

    /**
     * Scheduled pages whose publish time has passed, or that have no publish time.
     *
     * @return Collection<int, Page>
     */
    public function dueScheduledPages(CarbonInterface $now): Collection;
}
