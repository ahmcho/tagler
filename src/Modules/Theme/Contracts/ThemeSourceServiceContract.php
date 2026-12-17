<?php

namespace Tagler\Modules\Theme\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tagler\Crud\Exceptions\ModelHasRelationsException;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;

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
     * @throws ModelHasRelationsException when another source of the theme uses it, when pages pick it as their layout, or when it is the default layout
     */
    public function delete(ThemeSource $source, ?int $userId = null): void;

    /**
     * Gives a source a new name: every locale of a content block, or the one row of another type. The calls to it
     * in the theme's Twig sources change too, such as `content('old')` to `content('new')`. The revisions stay
     * with the source. When the layout of the active theme is renamed, the pages that pick it move to the new name.
     *
     * @return array{sources: list<string>, pages: list<string>} the labels of the sources whose calls changed, and the titles of the pages that moved
     *
     * @throws ModelHasRelationsException when the source is the default layout
     * @throws NotFoundHttpException when the source does not exist
     */
    public function rename(Theme $theme, ThemeSourceTypeEnum $type, string $name, string $newName, ?int $userId = null): array;

    /**
     * Copies a source to a new name: every locale of a content block, or the one row of another type.
     *
     * @throws NotFoundHttpException when the source does not exist
     */
    public function duplicate(Theme $theme, ThemeSourceTypeEnum $type, string $name, string $newName, ?int $userId = null): void;

    /**
     * Deletes every locale of a content block.
     *
     * @throws ModelHasRelationsException when a Twig source of the theme calls the block
     * @throws NotFoundHttpException when the block does not exist
     */
    public function deleteContent(Theme $theme, string $name, ?int $userId = null): void;

    /**
     * Puts a revision's body back. The restore keeps a new revision, so it can be undone too.
     *
     * @throws NotFoundHttpException when the revision does not belong to the source
     */
    public function restore(ThemeSource $source, int $revisionId, ?int $userId = null): ThemeSource;

    /**
     * The source of the theme with this slug, or null. Pass a null locale for every type but content.
     */
    public function find(string $themeSlug, ThemeSourceTypeEnum $type, string $name, ?string $locale): ?ThemeSource;

    /**
     * The revisions of a source, newest first, with their users.
     *
     * @return Collection<int, ThemeSourceRevision>
     */
    public function revisions(ThemeSource $source): Collection;

    /**
     * The CSS or JS asset at this path in the theme with this slug, or null.
     */
    public function findAsset(string $themeSlug, string $path): ?ThemeSource;

    /**
     * Problems in a source body that do not block the save, as translated messages. A layout without
     * `{{ cms_head() }}` gets one, because its pages lose their search and sharing tags.
     *
     * @return list<string>
     */
    public function warnings(ThemeSourceTypeEnum $type, string $body): array;

    /**
     * The labels of the other sources of the theme that use this layout, partial, content block or asset, such as
     * `template/home`. Templates are never used by name, so they give an empty list.
     *
     * @return list<string>
     */
    public function usedBy(ThemeSource $source): array;

    /**
     * The public pages the editor offers to preview a source on, in one locale: the homepage, the blog, the latest
     * post, a missing page and every live page by title.
     *
     * @return list<array{key: string, label: string, url: string}>
     */
    public function previewPages(string $locale): array;
}
