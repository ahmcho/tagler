<?php

namespace Tagler\Modules\Blog\Adapters;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use stdClass;
use Tagler\Modules\Blog\Adapters\Contracts\BlogSourceAdapterContract;

/**
 * Tables of OctoberCMS with RainLab.Blog. Translations are in `rainlab_translate_attributes` (RainLab.Translate) or
 * in `system_translate_attributes` (OctoberCMS 4).
 */
class OctoberAdapter implements BlogSourceAdapterContract
{
    public function __construct(private readonly Connection $connection) {}

    public function isCompatible(): bool
    {
        return $this->hasTable('rainlab_blog_posts') && $this->hasTable('rainlab_blog_categories');
    }

    public function posts(): array
    {
        return array_values($this->connection->table('rainlab_blog_posts')->orderBy('id')->get()->all());
    }

    /**
     * @return list<stdClass>
     */
    public function categories(): array
    {
        return array_values($this->connection->table('rainlab_blog_categories')->orderBy('nest_left')->orderBy('id')->get()->all());
    }

    /**
     * @return array<int, list<string>> post id => category ids
     */
    public function postCategories(): array
    {
        return $this->connection->table('rainlab_blog_posts_categories')
            ->orderBy('category_id')
            ->get(['post_id', 'category_id'])
            ->groupBy('post_id')
            ->map(fn (Collection $rows): array => array_values($rows->map(fn (stdClass $row): string => (string) $row->category_id)->all()))
            ->all();
    }

    public function authorEmails(): array
    {
        return $this->hasTable('backend_users') ? $this->connection->table('backend_users')->pluck('email', 'id')->all() : [];
    }

    /**
     * The first featured image of each post.
     *
     * @return array<int, string> post id => file name on the disk
     */
    public function covers(): array
    {
        if (! $this->hasTable('system_files')) {
            return [];
        }

        return $this->connection->table('system_files')
            ->where('attachment_type', 'RainLab\Blog\Models\Post')
            ->where('field', 'featured_images')
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->pluck('disk_name', 'attachment_id')
            ->all();
    }

    /**
     * The default language first, then the others. Null when no translation plugin is installed.
     *
     * @return list<string>|null
     */
    public function languages(): ?array
    {
        if ($this->hasTable('rainlab_translate_locales')) {
            $codes = $this->connection->table('rainlab_translate_locales')->orderByDesc('is_default')->orderBy('id')->pluck('code');
        } elseif ($this->hasTable('system_site_definitions')) {
            $codes = $this->connection->table('system_site_definitions')->orderByDesc('is_primary')->orderBy('id')->pluck('locale');
        } else {
            return null;
        }

        $codes = $codes->filter()->map(strval(...))->unique()->all();

        return $codes === [] ? null : array_values($codes);
    }

    /**
     * @param  string  $model  `Post` or `Category`
     * @return array<int, array<string, array<string, string>>> record id => language => attribute => value
     */
    public function translations(string $model): array
    {
        $translations = [];

        if ($this->hasTable('rainlab_translate_attributes')) {
            foreach ($this->translationRows('rainlab_translate_attributes', $model) as $row) {
                $values = json_decode((string) $row->attribute_data, true);

                foreach (is_array($values) ? array_filter($values, is_string(...)) : [] as $attribute => $value) {
                    $translations[(int) $row->model_id][$row->locale][$attribute] = $value;
                }
            }
        }

        if ($this->hasTable('system_translate_attributes')) {
            foreach ($this->translationRows('system_translate_attributes', $model) as $row) {
                $translations[(int) $row->model_id][$row->locale][$row->attribute] = (string) $row->value;
            }
        }

        return $translations;
    }

    /**
     * @return Collection<int, stdClass>
     */
    private function translationRows(string $table, string $model): Collection
    {
        return $this->connection->table($table)->where('model_type', 'RainLab\Blog\Models\\'.$model)->orderBy('id')->get();
    }

    private function hasTable(string $table): bool
    {
        return $this->connection->getSchemaBuilder()->hasTable($table);
    }
}
