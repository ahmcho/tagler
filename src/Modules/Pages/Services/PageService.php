<?php

namespace Tagler\Modules\Pages\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Meta\Repositories\Contracts\SeoMetaRepositoryContract;
use Tagler\Modules\Meta\Resources\SeoMetaFormResource;
use Tagler\Modules\Pages\Concerns\HasPageTranslations;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tagler\Modules\Pages\Repositories\Contracts\PageRepositoryContract;
use Tagler\Modules\Pages\Repositories\Contracts\PageRevisionRepositoryContract;
use Tagler\Modules\Pages\Services\Contracts\PageServiceContract;
use Tagler\Modules\Pages\Support\PagePath;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * Owns the page rules. Paths follow the parent chain in each locale. A child
 * needs a translation in every locale its parent has, and a parent cannot lose
 * a locale that a child still uses. Only one homepage exists, and it can only
 * be assigned while it is live.
 */
class PageService extends BaseCrudService implements PageServiceContract
{
    use HasPageTranslations;

    public function __construct(
        private readonly PageRepositoryContract $pageRepository,
        private readonly PageRevisionRepositoryContract $revisionRepository,
        private readonly SeoMetaRepositoryContract $seoMetaRepository,
    ) {
        parent::__construct($pageRepository);
    }

    public function create(array $payload): Model
    {
        return DB::transaction(function () use ($payload): Model {
            $parent = $this->findParent($payload['parent_id'] ?? null);

            /** @var Page $page */
            $page = $this->pageRepository->create($this->pageAttributes($payload, $parent));

            $this->syncTranslations($page, $parent, $payload['translations']);
            $this->recordRevision($page);

            return $page;
        });
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        return DB::transaction(function () use ($modelOrModelId, $payload): Model {
            /** @var Page $page */
            $page = $this->pageRepository->findById($modelOrModelId);

            $parent = $page->is_homepage ? null : $this->findParent($payload['parent_id'] ?? null);

            $this->assertNotUnderItself($page, $parent);

            /** @var Page $page */
            $page = $this->pageRepository->update($page, $this->pageAttributes($payload, $parent));

            $this->syncTranslations($page, $parent, $payload['translations']);
            $this->refreshDescendantPaths($page);
            $this->recordRevision($page);

            return $page;
        });
    }

    public function assignHomepage(Page $page): Page
    {
        if (! $page->isLive(LocalDateFormatter::now())) {
            throw ValidationException::withMessages([
                'is_homepage' => __('pages.errors.homepage_requires_live_page'),
            ]);
        }

        return DB::transaction(function () use ($page): Page {
            $this->releaseHomepage($page);

            $page->parent_id = null;
            $page->is_homepage = true;
            $page->save();

            $page->syncTranslations(array_fill_keys($page->load('translations')->availableLocales(), ['path' => PagePath::HOMEPAGE]));

            $this->refreshDescendantPaths($page);

            return $page;
        });
    }

    /**
     * A page with children cannot be deleted. Deleting it would leave the children
     * with paths that no longer match their ancestors.
     */
    public function delete(int|Model $modelOrModelId): bool
    {
        /** @var Page $page */
        $page = $modelOrModelId instanceof Model
            ? $modelOrModelId
            : $this->pageRepository->findById($modelOrModelId);

        if ($this->pageRepository->childrenOf($page)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'delete' => __('pages.errors.has_children'),
            ]);
        }

        return $this->pageRepository->deleteById($page);
    }

    public function publish(Page $page): Page
    {
        $page->status = PageStatusEnum::Published;

        if ($page->publish_date === null) {
            $now = LocalDateFormatter::now();
            $page->publish_date = $now->copy()->startOfDay();
            $page->publish_time = $now->format('H:i');
        }

        $page->save();

        return $page;
    }

    public function revisions(Page $page): Collection
    {
        return $this->revisionRepository->latestForPage($page, (int) config('modules.pages.revisions.keep'));
    }

    public function findRevision(Page $page, int $revisionId): ?PageRevision
    {
        return $this->revisionRepository->findForPage($page, $revisionId);
    }

    /**
     * Saves each page one by one, so model events and the activity log run for every change.
     */
    public function publishDueScheduled(CarbonInterface $now): int
    {
        $pages = $this->pageRepository->dueScheduledPages($now);

        foreach ($pages as $page) {
            $this->publish($page);
        }

        return $pages->count();
    }

    /**
     * Unpublishing keeps the homepage flag. The page is simply not live, so `/` shows a 404 until the page is published again.
     */
    public function unpublish(Page $page): Page
    {
        $page->status = PageStatusEnum::Draft;
        $page->save();

        return $page;
    }

    public function resolvePath(string $locale, ?int $parentId, string $slug): ?PagePath
    {
        try {
            return $this->pathUnder($this->findParent($parentId), $locale, $slug);
        } catch (ValidationException) {
            return null;
        }
    }

    public function parentHasLocale(?int $parentId, string $locale): bool
    {
        $parent = $this->findParent($parentId);

        return $parent === null || $parent->load('translations')->translationFor($locale) !== null;
    }

    public function pathIsTaken(string $locale, PagePath $path, ?int $ignorePageId = null): bool
    {
        return $this->pageRepository->pathIsTaken($locale, $path->value, $ignorePageId);
    }

    /**
     * Saves the page as it is now, after an explicit create or update. Publish and homepage changes are not saves.
     */
    private function recordRevision(Page $page): void
    {
        $page->load(['translations', 'seoMeta.ogImage', 'seoMeta.twitterImage']);

        $this->revisionRepository->create([
            'page_id' => $page->id,
            'user_id' => auth()->user()?->id,
            'snapshot' => $this->snapshotOf($page),
        ]);

        $this->revisionRepository->pruneForPage($page, (int) config('modules.pages.revisions.keep'));
    }

    /**
     * The page in the same shape as a save payload, so a revision can be loaded back into the form. Each locale
     * holds its stored meta with image uuids. A locale with only automatic meta holds all nulls, so loading the
     * revision resets it to automatic.
     *
     * @return array<string, mixed>
     */
    private function snapshotOf(Page $page): array
    {
        return [
            'status' => $page->status,
            'parent_id' => $page->parent_id,
            'publish_date' => $page->publish_date?->toDateString(),
            'publish_time' => $page->publish_time,
            'layout' => $page->layout,
            'code' => $page->code,
            'translations' => collect($page->translationsMap())
                ->only($page->availableLocales())
                ->map(fn (array $values, string $locale): array => [
                    'title' => $values['title'],
                    'subtitle' => $values['subtitle'] ?? null,
                    'slug' => $values['slug'],
                    'body' => $values['body'] ?? null,
                    'body_format' => $values['body_format'] ?? BodyFormatEnum::Html->value,
                    'meta' => SeoMetaFormResource::make($page->seoMetaFor($locale))->resolve(),
                ])
                ->all(),
        ];
    }

    /**
     * Gives up the homepage flag so another page can take `/`. The old homepage
     * becomes a top-level page, and its paths are rebuilt from its slugs.
     */
    private function releaseHomepage(Page $incoming): void
    {
        $current = $this->pageRepository->findHomepage();

        if ($current === null || $current->is($incoming)) {
            return;
        }

        $current->is_homepage = false;
        $current->save();

        $paths = [];

        foreach ($current->availableLocales() as $locale) {
            $path = $this->pathUnder(null, $locale, (string) $current->translationFor($locale)?->slug);

            if ($this->pageRepository->pathIsTaken($locale, $path->value, $current->id)) {
                throw ValidationException::withMessages([
                    'is_homepage' => __('pages.errors.path_taken', ['path' => $path->value]),
                ]);
            }

            $paths[$locale] = ['path' => $path->value];
        }

        $current->syncTranslations($paths);

        $this->refreshDescendantPaths($current);
    }

    /**
     * The page columns of a save. The code section changes only when the payload holds it, because the request
     * leaves it out for users who may not edit it.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pageAttributes(array $payload, ?Page $parent): array
    {
        return [
            'parent_id' => $parent?->id,
            'status' => $payload['status'],
            'layout' => $payload['layout'] ?? null,
            ...(array_key_exists('code', $payload) ? ['code' => $payload['code']] : []),
            'publish_date' => $payload['publish_date'] ?? null,
            'publish_time' => $payload['publish_time'] ?? null,
        ];
    }
}
