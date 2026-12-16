<?php

namespace App\Modules\Theme\Contracts;

use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Models\ThemeSource;
use Crud\Exceptions\ModelHasRelationsException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

interface ThemeSourceServiceContract
{
    /**
     * Creates or updates a source. A change keeps a revision and, when `$log` is true, an audit entry. Saving the
     * same body again changes nothing. Pass a null locale for every type but content.
     */
    public function save(Theme $theme, ThemeSourceTypeEnum $type, string $name, ?string $locale, string $body, ?int $userId = null, bool $log = true): ThemeSource;

    /**
     * Deletes a source and logs it.
     *
     * @throws ModelHasRelationsException when another source of the theme uses it
     */
    public function delete(ThemeSource $source, ?int $userId = null): void;

    /**
     * Puts a revision's body back. The restore keeps a new revision, so it can be undone too.
     *
     * @throws NotFoundHttpException when the revision does not belong to the source
     */
    public function restore(ThemeSource $source, int $revisionId, ?int $userId = null): ThemeSource;

    /**
     * The labels of the other sources of the theme that use this layout, partial or content block, such as
     * `template/home`. Other types are never used by name, so they give an empty list.
     *
     * @return list<string>
     */
    public function usedBy(ThemeSource $source): array;
}
