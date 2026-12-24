<?php

namespace Tagler\Modules\Theme\Services;

use App\Enums\ModuleEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tagler\Crud\Exceptions\ModelHasRelationsException;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Repositories\Contracts\PageRepositoryContract;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeAuditEventEnum;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeSourceRepositoryContract;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeSourceRevisionRepositoryContract;
use Tagler\Modules\Theme\Support\PublicThemeView;
use Tagler\Modules\Theme\Support\ThemeAudit;

/**
 * Saves, deletes and restores theme sources. It does not extend BaseCrudService, because a plain update or delete
 * would skip the revisions, the delete guard and the audit log.
 */
class ThemeSourceService implements ThemeSourceServiceContract
{
    public function __construct(
        private readonly ThemeSourceRepositoryContract $sources,
        private readonly ThemeSourceRevisionRepositoryContract $revisions,
        private readonly ThemeRegistryContract $registry,
        private readonly ThemeAudit $audit,
        private readonly PageRepositoryContract $pages,
        private readonly PostRepositoryContract $posts,
    ) {}

    public function previewPages(string $locale): array
    {
        $now = LocalDateFormatter::now();
        $hasBlog = modules(ModuleEnum::Blog)->isEnabled();
        $latestPost = $hasBlog ? ($this->posts->livePage($locale, $now, 1, 1)->items()[0] ?? null)?->publicUrl($locale) : null;
        $label = fn (string $key): string => __("translations.themes.preview_pages.{$key}");

        $fixed = array_filter([
            ['key' => 'home', 'label' => $label('home'), 'url' => "/{$locale}"],
            $hasBlog ? ['key' => 'blog', 'label' => $label('blog'), 'url' => route('blog.public.index', ['locale' => $locale], false)] : null,
            $latestPost === null ? null : ['key' => 'post', 'label' => $label('post'), 'url' => $latestPost],
            ['key' => 'not_found', 'label' => $label('not_found'), 'url' => "/{$locale}/theme-preview-not-found"],
        ]);

        $pages = $this->pages->liveInLocale($locale, $now)
            ->map(fn (Page $page): array => ['key' => 'page-'.$page->id, 'label' => (string) $page->translationFor($locale)?->title, 'url' => (string) $page->publicUrl($locale)])
            ->reject(fn (array $page): bool => $page['url'] === "/{$locale}")
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return [...array_values($fixed), ...$pages];
    }

    public function save(Theme $theme, ThemeSourceTypeEnum $type, string $name, ?string $locale, string $body, ?int $userId = null, bool $log = true): ThemeSource
    {
        $locale = $type === ThemeSourceTypeEnum::Content ? $locale : null;

        $source = DB::transaction(function () use ($theme, $type, $name, $locale, $body, $userId, $log): ThemeSource {
            $source = $this->sources->findSource($theme->id, $type, $name, $locale);

            if ($source !== null && $source->body === $body) {
                return $source;
            }

            /** @var ThemeSource $source */
            $source = $source === null
                ? $this->sources->create(['theme_id' => $theme->id, 'type' => $type, 'name' => $name, 'locale' => $locale, 'body' => $body])
                : $this->sources->update($source, ['body' => $body]);

            $this->recordRevision($source, $userId);

            if ($log) {
                $this->audit->log($theme, ThemeAuditEventEnum::Saved, $userId, ['source' => $source->label()]);
            }

            return $source;
        });

        $this->registry->forget();

        return $source;
    }

    public function delete(ThemeSource $source, ?int $userId = null): void
    {
        $users = $this->usedBy($source);

        if ($users !== []) {
            throw new ModelHasRelationsException(__('theme.errors.source_in_use', [
                'source' => $source->label(),
                'sources' => implode(', ', $users),
            ]));
        }

        // Templates extend the `layout` variable, which falls back to the default layout, so no source names it.
        if ($source->type === ThemeSourceTypeEnum::Layout && $source->name === PublicThemeView::DEFAULT_LAYOUT) {
            throw new ModelHasRelationsException(__('theme.errors.default_layout', ['source' => $source->label()]));
        }

        $pages = $this->pagesUsing($source->theme, $source->type, $source->name);

        if ($pages->isNotEmpty()) {
            throw new ModelHasRelationsException(__('theme.errors.layout_in_use_by_pages', [
                'source' => $source->label(),
                'pages' => implode(', ', self::pageTitles($pages)),
            ]));
        }

        DB::transaction(function () use ($source, $userId): void {
            $this->sources->deleteById($source->id);
            $this->audit->log($source->theme, ThemeAuditEventEnum::Deleted, $userId, ['source' => $source->label()]);
        });

        $this->registry->forget();
    }

    public function restore(ThemeSource $source, int $revisionId, ?int $userId = null): ThemeSource
    {
        $revision = $this->revisions->findForSource($source, $revisionId);

        if ($revision === null) {
            throw new NotFoundHttpException;
        }

        $source = DB::transaction(function () use ($source, $revision, $userId): ThemeSource {
            /** @var ThemeSource $source */
            $source = $this->sources->update($source, ['body' => $revision->snapshot['body']]);

            $this->recordRevision($source, $userId);
            $this->audit->log($source->theme, ThemeAuditEventEnum::Restored, $userId, ['source' => $source->label(), 'revision_id' => $revision->id]);

            return $source;
        });

        $this->registry->forget();

        return $source;
    }

    public function rename(Theme $theme, ThemeSourceTypeEnum $type, string $name, string $newName, ?int $userId = null): array
    {
        if ($type === ThemeSourceTypeEnum::Layout && $name === PublicThemeView::DEFAULT_LAYOUT) {
            throw new ModelHasRelationsException(__('theme.errors.default_layout_rename', ['source' => $type->value.'/'.$name]));
        }

        $sources = $this->named($theme, $type, $name);
        $pages = $this->pagesUsing($theme, $type, $name);

        $changed = DB::transaction(function () use ($theme, $type, $name, $newName, $sources, $pages, $userId): array {
            foreach ($sources as $source) {
                $this->sources->update($source, ['name' => $newName]);
            }

            $changed = [];

            foreach ($this->callers($theme->id, $type, $name) as $caller) {
                $this->save($theme, $caller->type, $caller->name, $caller->locale, $this->rewriteCalls($type, $name, $newName, $caller->body), $userId);
                $changed[] = $caller->label();
            }

            foreach ($pages as $page) {
                $this->pages->update($page, ['layout' => $newName]);
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Renamed, $userId, ['source' => $type->value.'/'.$name, 'to' => $type->value.'/'.$newName]);

            return ['sources' => $changed, 'pages' => self::pageTitles($pages)];
        });

        $this->registry->forget();

        return $changed;
    }

    public function duplicate(Theme $theme, ThemeSourceTypeEnum $type, string $name, string $newName, ?int $userId = null): void
    {
        $sources = $this->named($theme, $type, $name);

        DB::transaction(function () use ($theme, $type, $name, $newName, $sources, $userId): void {
            foreach ($sources as $source) {
                $this->save($theme, $type, $newName, $source->locale, $source->body, $userId, log: false);
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Duplicated, $userId, ['source' => $type->value.'/'.$name, 'to' => $type->value.'/'.$newName]);
        });

        $this->registry->forget();
    }

    public function deleteContent(Theme $theme, string $name, ?int $userId = null): void
    {
        $blocks = $this->named($theme, ThemeSourceTypeEnum::Content, $name);
        $callers = $this->callers($theme->id, ThemeSourceTypeEnum::Content, $name);

        if ($callers->isNotEmpty()) {
            throw new ModelHasRelationsException(__('theme.errors.source_in_use', [
                'source' => 'content/'.$name,
                'sources' => $callers->map(fn (ThemeSource $caller): string => $caller->label())->implode(', '),
            ]));
        }

        DB::transaction(function () use ($theme, $name, $blocks, $userId): void {
            foreach ($blocks as $block) {
                $this->sources->deleteById($block->id);
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Deleted, $userId, ['source' => 'content/'.$name]);
        });

        $this->registry->forget();
    }

    public function find(string $themeSlug, ThemeSourceTypeEnum $type, string $name, ?string $locale): ?ThemeSource
    {
        return $this->sources->findSourceForThemeSlug($themeSlug, $type, $name, $type === ThemeSourceTypeEnum::Content ? $locale : null);
    }

    public function revisions(ThemeSource $source): Collection
    {
        return $this->revisions->forSource($source);
    }

    public function findAsset(string $themeSlug, string $path): ?ThemeSource
    {
        return $this->sources->findSourceForThemeSlug($themeSlug, ThemeSourceTypeEnum::Asset, $path, null);
    }

    public function warnings(ThemeSourceTypeEnum $type, string $body): array
    {
        if ($type === ThemeSourceTypeEnum::Layout && preg_match('/\{\{-?\s*cms_head\(\s*\)/', $body) !== 1) {
            return [__('theme.warnings.missing_cms_head')];
        }

        return [];
    }

    public function usedBy(ThemeSource $source): array
    {
        if ($this->hasOtherLocale($source)) {
            return [];
        }

        return array_values($this->callers($source->theme_id, $source->type, $source->name, $source->id)
            ->map(fn (ThemeSource $caller): string => $caller->label())
            ->all());
    }

    /**
     * A content block with another locale left still serves `content('name')` through the fallback, so deleting
     * one locale is never blocked.
     */
    private function hasOtherLocale(ThemeSource $source): bool
    {
        return $source->type === ThemeSourceTypeEnum::Content
            && $this->sources->hasOtherLocale($source);
    }

    /**
     * The pages that pick this layout. Pages render with the active theme only, so another theme's layout has none.
     *
     * @return Collection<int, Page>
     */
    private function pagesUsing(Theme $theme, ThemeSourceTypeEnum $type, string $name): Collection
    {
        if ($type !== ThemeSourceTypeEnum::Layout || ! $theme->is_active) {
            return new Collection;
        }

        return $this->pages->usingLayout($name);
    }

    /**
     * The page titles in the app locale, for a message. A page without a title there shows its id.
     *
     * @param  Collection<int, Page>  $pages
     * @return list<string>
     */
    private static function pageTitles(Collection $pages): array
    {
        return array_values($pages
            ->map(fn (Page $page): string => (string) ($page->translationFor(app()->getLocale())?->title ?: '#'.$page->id))
            ->all());
    }

    /**
     * Every row of a source name: each locale of a content block, or the one row of another type.
     *
     * @return Collection<int, ThemeSource>
     */
    private function named(Theme $theme, ThemeSourceTypeEnum $type, string $name): Collection
    {
        $sources = $this->sources->forName($theme->id, $type, $name);

        if ($sources->isEmpty()) {
            throw new NotFoundHttpException;
        }

        return $sources;
    }

    /**
     * The Twig sources of the theme that use a source by name. A content block is HTML, so its text is not a call.
     *
     * @return Collection<int, ThemeSource>
     */
    private function callers(int $themeId, ThemeSourceTypeEnum $type, string $name, int $exceptId = 0): Collection
    {
        $pattern = self::callPattern($type, $name);

        if ($pattern === null) {
            return new Collection;
        }

        return $this->sources->containing($themeId, self::reference($type, $name), $exceptId)
            ->filter(fn (ThemeSource $source): bool => $source->type->isTwig() && preg_match($pattern, $source->body) === 1)
            ->values();
    }

    /**
     * Changes each call to the old name in a body into a call to the new name.
     */
    private function rewriteCalls(ThemeSourceTypeEnum $type, string $name, string $newName, string $body): string
    {
        return (string) preg_replace_callback(
            (string) self::callPattern($type, $name),
            fn (array $match): string => str_replace(
                $match[1].self::reference($type, $name).$match[1],
                $match[1].self::reference($type, $newName).$match[1],
                $match[0],
            ),
            $body,
        );
    }

    /**
     * How a Twig source calls a source by name, with the quote as group 1. Templates are never called by name.
     */
    private static function callPattern(ThemeSourceTypeEnum $type, string $name): ?string
    {
        $reference = preg_quote(self::reference($type, $name), '/');

        return match ($type) {
            ThemeSourceTypeEnum::Layout => "/\{%-?\s*extends\s+(['\"]){$reference}\\1/",
            ThemeSourceTypeEnum::Partial => "/\{%-?\s*partial\s+(['\"]){$reference}\\1/",
            ThemeSourceTypeEnum::Content => "/\bcontent\(\s*(['\"]){$reference}\\1\s*\)/",
            ThemeSourceTypeEnum::Asset => "/\basset\(\s*(['\"]){$reference}\\1\s*\)/",
            ThemeSourceTypeEnum::Template => null,
        };
    }

    /**
     * The text inside the quotes of a call: `layouts/default` for a layout, the name for the other types.
     */
    private static function reference(ThemeSourceTypeEnum $type, string $name): string
    {
        return $type === ThemeSourceTypeEnum::Layout ? 'layouts/'.$name : $name;
    }

    private function recordRevision(ThemeSource $source, ?int $userId): void
    {
        $this->revisions->create([
            'theme_source_id' => $source->id,
            'user_id' => $userId,
            'snapshot' => ['body' => $source->body],
        ]);

        $this->revisions->pruneForSource($source, (int) config('modules.theme.revisions.keep'));
    }
}
