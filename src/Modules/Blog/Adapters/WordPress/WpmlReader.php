<?php

namespace Tagler\Modules\Blog\Adapters\WordPress;

use Closure;
use stdClass;
use Tagler\Modules\Blog\Adapters\Contracts\WordPressTranslationReaderContract;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;
use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;

/**
 * WPML saves the language and the group (`trid`) of each record in `icl_translations`.
 */
class WpmlReader implements WordPressTranslationReaderContract
{
    public function __construct(private readonly WordPressAdapter $adapter) {}

    public function plugin(): BlogImportPluginEnum
    {
        return BlogImportPluginEnum::Wpml;
    }

    public function isPresent(): bool
    {
        return $this->adapter->hasTable('icl_translations') && $this->adapter->wpmlRows('post_post') !== [];
    }

    public function defaultLanguage(): string
    {
        return (string) ($this->adapter->arrayOption('icl_sitepress_settings')['default_language'] ?? $this->languages()[0] ?? 'en');
    }

    public function languages(): array
    {
        return array_values(array_unique(array_column($this->adapter->wpmlRows('post_post'), 'language_code')));
    }

    public function posts(array $rows, Closure $toHtml): array
    {
        foreach ($rows as $row) {
            $row->post_content = $toHtml((string) $row->post_content);
        }

        return $this->group($rows, 'ID', 'post_post');
    }

    public function terms(array $rows, string $taxonomy): array
    {
        return $this->group($rows, 'term_taxonomy_id', 'tax_'.$taxonomy);
    }

    /**
     * @param  list<stdClass>  $rows
     * @return list<non-empty-array<string, stdClass>>
     */
    private function group(array $rows, string $idColumn, string $elementType): array
    {
        $translations = array_column($this->adapter->wpmlRows($elementType), null, 'element_id');
        $default = $this->defaultLanguage();
        $groups = [];

        foreach ($rows as $row) {
            $id = $row->{$idColumn};
            $translation = $translations[$id] ?? null;
            $groups[$translation === null ? 'single-'.$id : 'group-'.$translation->trid][$translation->language_code ?? $default] = $row;
        }

        return array_values($groups);
    }
}
