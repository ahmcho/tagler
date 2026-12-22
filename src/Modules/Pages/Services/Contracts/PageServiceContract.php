<?php

namespace Tagler\Modules\Pages\Services\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tagler\Modules\Pages\Support\PagePath;

interface PageServiceContract extends BaseCrudServiceContract
{
    /**
     * @param  array<string, mixed>  $payload  Validated input: status, parent, publish time, layout and translations per locale
     */
    public function create(array $payload): Model;

    /**
     * @param  array<string, mixed>  $payload  Validated input: status, parent, publish time, layout and translations per locale
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * Makes the page the only homepage. The page must be live.
     */
    public function assignHomepage(Page $page): Page;

    public function publish(Page $page): Page;

    /**
     * The newest revisions of the page, newest first, up to the configured number to keep.
     *
     * @return Collection<int, PageRevision>
     */
    public function revisions(Page $page): Collection;

    /**
     * The revision when it belongs to the page, otherwise null.
     */
    public function findRevision(Page $page, int $revisionId): ?PageRevision;

    /**
     * Publishes each scheduled page whose publish time has passed. Returns how many pages changed.
     */
    public function publishDueScheduled(CarbonInterface $now): int;

    public function unpublish(Page $page): Page;

    /**
     * Sets one status on many pages. Scheduled gives every page the same publish date and time. Published gives the
     * current date and time to the pages without a date. Ids with no page are ignored. Returns how many pages were
     * found.
     *
     * @param  array<int, int>  $ids
     */
    public function updateStatusMany(array $ids, PageStatusEnum $status, ?string $publishDate = null, ?string $publishTime = null): int;

    /**
     * Deletes many pages with everything they own. A page with a child outside the batch refuses the whole batch.
     * Ids with no page are ignored. Returns how many pages were deleted.
     *
     * @param  array<int, int>  $ids
     */
    public function deleteMany(array $ids): int;

    /**
     * The path a page with this parent and slug gets in this locale, or null when the slug is invalid or too deep.
     */
    public function resolvePath(string $locale, ?int $parentId, string $slug): ?PagePath;

    /**
     * Whether the parent has a translation in this locale. A child cannot exist in a locale its parent lacks.
     */
    public function parentHasLocale(?int $parentId, string $locale): bool;

    public function pathIsTaken(string $locale, PagePath $path, ?int $ignorePageId = null): bool;
}
