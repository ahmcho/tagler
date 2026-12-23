<?php

namespace Tagler\Modules\Blog\Adapters\Contracts;

use Closure;
use stdClass;
use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;

/**
 * Groups WordPress rows by record and language. Polylang and WPML have one row for each language. qTranslate and
 * TranslatePress have one row for all languages, so their readers return a changed copy of it for each language.
 */
interface WordPressTranslationReaderContract
{
    public function plugin(): BlogImportPluginEnum;

    /**
     * Whether the database has data of this plugin.
     */
    public function isPresent(): bool;

    public function defaultLanguage(): string;

    /**
     * @return list<string>
     */
    public function languages(): array;

    /**
     * @param  list<stdClass>  $rows
     * @param  Closure(string): string  $toHtml  turns WordPress content into HTML
     * @return list<non-empty-array<string, stdClass>> one entry for each post: language => row, with HTML content
     */
    public function posts(array $rows, Closure $toHtml): array;

    /**
     * @param  list<stdClass>  $rows
     * @param  string  $taxonomy  `category` or `post_tag`
     * @return list<non-empty-array<string, stdClass>> one entry for each term: language => row
     */
    public function terms(array $rows, string $taxonomy): array;
}
