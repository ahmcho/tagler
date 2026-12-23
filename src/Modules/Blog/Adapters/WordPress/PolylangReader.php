<?php

namespace Tagler\Modules\Blog\Adapters\WordPress;

use Closure;
use stdClass;
use Tagler\Modules\Blog\Adapters\Contracts\WordPressTranslationReaderContract;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;
use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;

/**
 * Polylang saves the language of a record as a term, and each group of translations in a term description.
 */
class PolylangReader implements WordPressTranslationReaderContract
{
    public function __construct(private readonly WordPressAdapter $adapter) {}

    public function plugin(): BlogImportPluginEnum
    {
        return BlogImportPluginEnum::Polylang;
    }

    public function isPresent(): bool
    {
        return $this->adapter->arrayOption('polylang') !== [] && $this->languages() !== [];
    }

    public function defaultLanguage(): string
    {
        return (string) ($this->adapter->arrayOption('polylang')['default_lang'] ?? $this->languages()[0] ?? 'en');
    }

    public function languages(): array
    {
        return array_map(fn (stdClass $term): string => $term->slug, $this->adapter->terms('language'));
    }

    public function posts(array $rows, Closure $toHtml): array
    {
        foreach ($rows as $row) {
            $row->post_content = $toHtml((string) $row->post_content);
        }

        return $this->group($rows, 'ID', 'language', 'post_translations');
    }

    public function terms(array $rows, string $taxonomy): array
    {
        return $this->group($rows, 'term_id', 'term_language', 'term_translations');
    }

    /**
     * @param  list<stdClass>  $rows
     * @return list<non-empty-array<string, stdClass>>
     */
    private function group(array $rows, string $idColumn, string $languageTaxonomy, string $groupTaxonomy): array
    {
        $rowsById = array_column($rows, null, $idColumn);
        $groups = [];

        foreach ($this->adapter->translationGroups($groupTaxonomy) as $ids) {
            $group = array_filter(array_map(fn (int $id): ?stdClass => $rowsById[$id] ?? null, $ids));

            if ($group !== []) {
                $groups[] = $group;
                $rowsById = array_diff_key($rowsById, array_flip($ids));
            }
        }

        // A record that has no translations is in no group.
        $languages = $this->adapter->relations($languageTaxonomy);
        $default = $this->defaultLanguage();

        foreach ($rowsById as $id => $row) {
            $slug = $languages[$id][0]->slug ?? $default;
            $groups[] = [preg_replace('/^pll_/', '', $slug) => $row];
        }

        return $groups;
    }
}
