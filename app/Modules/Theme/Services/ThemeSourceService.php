<?php

namespace App\Modules\Theme\Services;

use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeSourceServiceContract;
use App\Modules\Theme\Enums\ThemeAuditEventEnum;
use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Models\ThemeSource;
use App\Modules\Theme\Repositories\Contracts\ThemeSourceRepositoryContract;
use App\Modules\Theme\Repositories\Contracts\ThemeSourceRevisionRepositoryContract;
use App\Modules\Theme\Support\PublicThemeView;
use App\Modules\Theme\Support\ThemeAudit;
use Crud\Exceptions\ModelHasRelationsException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
    ) {}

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

    public function renameContent(Theme $theme, string $name, string $newName, ?int $userId = null): array
    {
        $blocks = $this->contentBlock($theme, $name);

        $changed = DB::transaction(function () use ($theme, $name, $newName, $blocks, $userId): array {
            foreach ($blocks as $block) {
                $this->sources->update($block, ['name' => $newName]);
            }

            $changed = [];

            foreach ($this->contentCallers($theme, $name) as $caller) {
                $body = (string) preg_replace(self::contentCallPattern($name), "content(\${1}{$newName}\${1})", $caller->body);
                $this->save($theme, $caller->type, $caller->name, $caller->locale, $body, $userId);
                $changed[] = $caller->label();
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Renamed, $userId, ['source' => 'content/'.$name, 'to' => 'content/'.$newName]);

            return $changed;
        });

        $this->registry->forget();

        return $changed;
    }

    public function duplicateContent(Theme $theme, string $name, string $newName, ?int $userId = null): void
    {
        $blocks = $this->contentBlock($theme, $name);

        DB::transaction(function () use ($theme, $name, $newName, $blocks, $userId): void {
            foreach ($blocks as $block) {
                $this->save($theme, ThemeSourceTypeEnum::Content, $newName, $block->locale, $block->body, $userId, log: false);
            }

            $this->audit->log($theme, ThemeAuditEventEnum::Duplicated, $userId, ['source' => 'content/'.$name, 'to' => 'content/'.$newName]);
        });

        $this->registry->forget();
    }

    public function deleteContent(Theme $theme, string $name, ?int $userId = null): void
    {
        $blocks = $this->contentBlock($theme, $name);
        $callers = $this->contentCallers($theme, $name);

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
        $name = preg_quote($source->name, '/');

        [$needle, $pattern] = match ($source->type) {
            ThemeSourceTypeEnum::Layout => ['layouts/'.$source->name, "/\{%-?\s*extends\s+(['\"])layouts\/{$name}\\1/"],
            ThemeSourceTypeEnum::Partial => [$source->name, "/\{%-?\s*partial\s+(['\"]){$name}\\1/"],
            ThemeSourceTypeEnum::Content => [$source->name, "/\bcontent\(\s*(['\"]){$name}\\1\s*\)/"],
            ThemeSourceTypeEnum::Asset => [$source->name, "/\basset\(\s*(['\"]){$name}\\1\s*\)/"],
            default => [null, null],
        };

        if ($needle === null || $this->hasOtherLocale($source)) {
            return [];
        }

        return $this->sources->containing($source->theme_id, $needle, $source->id)
            ->filter(fn (ThemeSource $other): bool => preg_match($pattern, $other->body) === 1)
            ->map(fn (ThemeSource $other): string => $other->label())
            ->values()
            ->all();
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
     * @return Collection<int, ThemeSource>
     */
    private function contentBlock(Theme $theme, string $name): Collection
    {
        $blocks = $this->sources->forName($theme->id, ThemeSourceTypeEnum::Content, $name);

        if ($blocks->isEmpty()) {
            throw new NotFoundHttpException;
        }

        return $blocks;
    }

    /**
     * The Twig sources of the theme that call `content('name')`. A content block is HTML, so its text is not a call.
     *
     * @return Collection<int, ThemeSource>
     */
    private function contentCallers(Theme $theme, string $name): Collection
    {
        return $this->sources->containing($theme->id, $name, 0)
            ->filter(fn (ThemeSource $source): bool => $source->type->isTwig() && preg_match(self::contentCallPattern($name), $source->body) === 1)
            ->values();
    }

    private static function contentCallPattern(string $name): string
    {
        return "/\\bcontent\\(\\s*(['\"])".preg_quote($name, '/').'\\1\\s*\\)/';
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
