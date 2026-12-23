<?php

namespace Tagler\Modules\Blog\Adapters;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use stdClass;
use Tagler\Modules\Blog\Adapters\Contracts\BlogSourceAdapterContract;

/**
 * Tables of WordPress and of its translation plugins.
 */
class WordPressAdapter implements BlogSourceAdapterContract
{
    public function __construct(private readonly Connection $connection) {}

    public function isCompatible(): bool
    {
        return $this->hasTable('posts') && $this->hasTable('term_taxonomy') && $this->hasTable('options');
    }

    public function posts(): array
    {
        return array_values($this->connection->table('posts')
            ->where('post_type', 'post')
            ->whereIn('post_status', ['publish', 'future', 'draft', 'pending', 'private'])
            ->orderBy('ID')
            ->get(['ID', 'post_author', 'post_date_gmt', 'post_title', 'post_name', 'post_content', 'post_excerpt', 'post_status', 'post_password'])
            ->all());
    }

    public function authorEmails(): array
    {
        return $this->connection->table('users')->pluck('user_email', 'ID')->all();
    }

    /**
     * @param  string  $taxonomy  `category` or `post_tag`
     * @return list<stdClass> rows with term_taxonomy_id, term_id, parent, name and slug
     */
    public function terms(string $taxonomy): array
    {
        return array_values($this->termQuery($taxonomy)
            ->orderBy('terms.name')
            ->orderBy('terms.term_id')
            ->get(['term_taxonomy.term_taxonomy_id', 'term_taxonomy.term_id', 'term_taxonomy.parent', 'terms.name', 'terms.slug'])
            ->all());
    }

    /**
     * @return array<int, list<stdClass>> post or term id => the terms it has in the taxonomy
     */
    public function relations(string $taxonomy): array
    {
        $relations = [];
        $rows = $this->termQuery($taxonomy)
            ->join('term_relationships', 'term_relationships.term_taxonomy_id', '=', 'term_taxonomy.term_taxonomy_id')
            ->orderBy('term_taxonomy.term_taxonomy_id')
            ->get(['term_relationships.object_id', 'term_taxonomy.term_taxonomy_id', 'terms.slug']);

        foreach ($rows as $row) {
            $relations[(int) $row->object_id][] = $row;
        }

        return $relations;
    }

    /**
     * Polylang saves each group of translations as a serialized array in a term description.
     *
     * @return list<array<string, int>> language => post or term id
     */
    public function translationGroups(string $taxonomy): array
    {
        return array_values(array_map(
            fn (mixed $description): array => array_map(intval(...), array_filter(self::unserialize($description), is_numeric(...))),
            $this->connection->table('term_taxonomy')->where('taxonomy', $taxonomy)->pluck('description')->all(),
        ));
    }

    /**
     * @param  string  $elementType  for example `post_post` or `tax_category`
     * @return list<stdClass> WPML rows with element_id, trid and language_code
     */
    public function wpmlRows(string $elementType): array
    {
        return array_values($this->connection->table('icl_translations')
            ->where('element_type', $elementType)
            ->whereNotNull('element_id')
            ->orderBy('translation_id')
            ->get(['element_id', 'trid', 'language_code'])
            ->all());
    }

    /**
     * The TranslatePress strings of one language.
     *
     * @return array<string, string> original => translated
     */
    public function dictionary(string $defaultLanguage, string $language): array
    {
        $table = strtolower("trp_dictionary_{$defaultLanguage}_{$language}");

        if (! $this->hasTable($table)) {
            return [];
        }

        return $this->connection->table($table)->where('status', '!=', 0)->where('translated', '!=', '')->pluck('translated', 'original')->all();
    }

    /**
     * @return array<int, string> post id => value
     */
    public function postMeta(string $key): array
    {
        return $this->connection->table('postmeta')->where('meta_key', $key)->orderBy('meta_id')->pluck('meta_value', 'post_id')->all();
    }

    /**
     * @return array<int, string> term id => value
     */
    public function termMeta(string $key): array
    {
        return $this->hasTable('termmeta')
            ? $this->connection->table('termmeta')->where('meta_key', $key)->orderBy('meta_id')->pluck('meta_value', 'term_id')->all()
            : [];
    }

    public function option(string $name): ?string
    {
        $value = $this->connection->table('options')->where('option_name', $name)->value('option_value');

        return $value === null ? null : (string) $value;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function arrayOption(string $name): array
    {
        return self::unserialize($this->option($name));
    }

    public function hasTable(string $table): bool
    {
        return $this->connection->getSchemaBuilder()->hasTable($table);
    }

    private function termQuery(string $taxonomy): Builder
    {
        return $this->connection->table('term_taxonomy')
            ->join('terms', 'terms.term_id', '=', 'term_taxonomy.term_id')
            ->where('term_taxonomy.taxonomy', $taxonomy);
    }

    /**
     * Objects are never created, because the old database is not trusted.
     *
     * @return array<array-key, mixed>
     */
    private static function unserialize(mixed $value): array
    {
        $result = @unserialize((string) $value, ['allowed_classes' => false]);

        return is_array($result) ? $result : [];
    }
}
