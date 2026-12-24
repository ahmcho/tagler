<?php

namespace Tagler\Modules\Transfer\Enums;

/**
 * Every table of the zip, in the order the import fills it: a table comes after the tables it points to. The import
 * empties them in the opposite order. Add a new content table here, or an import loses its rows.
 */
enum TransferTableEnum: string
{
    case Settings = 'settings';
    case Modules = 'modules';
    case Translations = 'translations';
    case Themes = 'themes';
    case ThemeSources = 'theme_sources';
    case ThemeRevisions = 'theme_revisions';
    case ThemeSourceRevisions = 'theme_source_revisions';
    case MediaFolders = 'media_folders';
    case Media = 'media';
    case Pages = 'pages';
    case PageRevisions = 'page_revisions';
    case Series = 'series';
    case Categories = 'categories';
    case Tags = 'tags';
    case Posts = 'posts';
    case PostRevisions = 'post_revisions';
    case CategoryPost = 'category_post';
    case PostTag = 'post_tag';
    case ModelTranslations = 'model_translations';
    case Mediables = 'mediables';
    case SeoMeta = 'seo_meta';

    /**
     * The column with the id of a user. The import replaces the value with the id of the user with the same email.
     */
    public function userColumn(): ?string
    {
        return match ($this) {
            self::Media => 'uploaded_by',
            self::MediaFolders => 'created_by',
            self::Posts => 'author_id',
            self::PageRevisions, self::PostRevisions, self::ThemeRevisions, self::ThemeSourceRevisions => 'user_id',
            default => null,
        };
    }

    /**
     * The type column of a table that can also hold rows of users. Those rows stay on their own server, and no
     * record points to a row of these tables, so the import gives the rows new ids.
     */
    public function morphColumn(): ?string
    {
        return match ($this) {
            self::ModelTranslations => 'translatable_type',
            self::Mediables => 'mediable_type',
            self::SeoMeta => 'metable_type',
            default => null,
        };
    }

    /**
     * True when `parent_id` points to the same table, so parents must exist before their children.
     */
    public function isTree(): bool
    {
        return in_array($this, [self::MediaFolders, self::Pages, self::Categories], true);
    }

    /**
     * The columns that make a row unique and give the rows a fixed order.
     *
     * @return non-empty-list<string>
     */
    public function keyColumns(): array
    {
        return match ($this) {
            self::CategoryPost => ['category_id', 'post_id'],
            self::PostTag => ['post_id', 'tag_id'],
            default => ['id'],
        };
    }
}
