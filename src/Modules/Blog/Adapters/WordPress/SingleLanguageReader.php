<?php

namespace Tagler\Modules\Blog\Adapters\WordPress;

use Closure;
use stdClass;
use Tagler\Modules\Blog\Adapters\Contracts\WordPressTranslationReaderContract;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;
use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;

/**
 * A site without a translation plugin.
 */
class SingleLanguageReader implements WordPressTranslationReaderContract
{
    public function __construct(private readonly WordPressAdapter $adapter) {}

    public function plugin(): BlogImportPluginEnum
    {
        return BlogImportPluginEnum::None;
    }

    public function isPresent(): bool
    {
        return true;
    }

    /**
     * WordPress leaves the option empty for US English.
     */
    public function defaultLanguage(): string
    {
        return $this->adapter->option('WPLANG') ?: 'en_US';
    }

    public function languages(): array
    {
        return [$this->defaultLanguage()];
    }

    public function posts(array $rows, Closure $toHtml): array
    {
        $language = $this->defaultLanguage();

        return array_map(function (stdClass $row) use ($language, $toHtml): array {
            $row->post_content = $toHtml((string) $row->post_content);

            return [$language => $row];
        }, $rows);
    }

    public function terms(array $rows, string $taxonomy): array
    {
        $language = $this->defaultLanguage();

        return array_map(fn (stdClass $row): array => [$language => $row], $rows);
    }
}
