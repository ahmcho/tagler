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
