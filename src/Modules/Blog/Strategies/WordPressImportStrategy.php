<?php

namespace Tagler\Modules\Blog\Strategies;

use Carbon\CarbonImmutable;
use stdClass;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;
use Tagler\Modules\Blog\Factories\WordPressTranslationReaderFactory;
use Tagler\Modules\Blog\Strategies\Contracts\BlogImportStrategyContract;
use Tagler\Modules\Blog\Support\Import\SourceBlog;
use Tagler\Modules\Blog\Support\Import\SourcePost;
use Tagler\Modules\Blog\Support\Import\SourceTerm;
use Tagler\Modules\Blog\Support\Import\WordPressContent;

/**
 * Posts, categories and tags of WordPress. The translation reader has already grouped the rows by language.
 */
class WordPressImportStrategy implements BlogImportStrategyContract
{
    public function __construct(
        private readonly WordPressAdapter $adapter,
        private readonly WordPressTranslationReaderFactory $readers,
    ) {}

    public function isCompatible(): bool
    {
        return $this->adapter->isCompatible();
    }

    public function read(): SourceBlog
    {
        $reader = $this->readers->make($this->adapter);
        $default = $reader->defaultLanguage();
        $files = $this->attachmentUrls();
        $content = new WordPressContent($files);

        $categories = $reader->terms($this->adapter->terms('category'), 'category');
        $tags = $reader->terms($this->adapter->terms('post_tag'), 'post_tag');

        return new SourceBlog(
            plugin: $reader->plugin(),
            defaultLanguage: $default,
            languages: $reader->languages(),
            categories: $this->terms($categories, $default),
            tags: $this->terms($tags, $default),
            posts: $this->posts(
                $reader->posts($this->adapter->posts(), $content->toHtml(...)),
                $default,
                $this->postTerms('category', $categories, $default),
                $this->postTerms('post_tag', $tags, $default),
                $files,
            ),
            homeUrl: $this->adapter->option('home'),
        );
    }

    /**
     * @param  list<non-empty-array<string, stdClass>>  $groups
     * @return list<SourceTerm>
     */
    private function terms(array $groups, string $default): array
    {
        $keys = [];

        foreach ($groups as $group) {
            foreach ($group as $row) {
                $keys[(int) $row->term_id] = $this->key($group, $default, 'term_id');
            }
        }

        return array_map(fn (array $group): SourceTerm => new SourceTerm(
            key: $this->key($group, $default, 'term_id'),
            parentKey: $keys[(int) $this->main($group, $default)->parent] ?? null,
            fields: array_map(fn (stdClass $row): array => ['name' => (string) $row->name, 'slug' => (string) $row->slug], $group),
        ), $groups);
    }

    /**
     * @param  list<non-empty-array<string, stdClass>>  $groups
     * @return array<int, list<string>> post id => keys of its terms
     */
    private function postTerms(string $taxonomy, array $groups, string $default): array
    {
        $keys = [];

        foreach ($groups as $group) {
            foreach ($group as $row) {
                $keys[(int) $row->term_taxonomy_id] = $this->key($group, $default, 'term_id');
            }
        }

        return array_map(
            fn (array $rows): array => array_values(array_filter(array_map(fn (stdClass $row): ?string => $keys[(int) $row->term_taxonomy_id] ?? null, $rows))),
            $this->adapter->relations($taxonomy),
        );
    }

    /**
     * @param  list<non-empty-array<string, stdClass>>  $groups
     * @param  array<int, list<string>>  $categories
     * @param  array<int, list<string>>  $tags
     * @param  array<int, string>  $files
     * @return list<SourcePost>
     */
    private function posts(array $groups, string $default, array $categories, array $tags, array $files): array
    {
        $emails = $this->adapter->authorEmails();
        $thumbnails = $this->adapter->postMeta('_thumbnail_id');

        return array_map(function (array $group) use ($default, $categories, $tags, $files, $emails, $thumbnails): SourcePost {
            $main = $this->main($group, $default);
            // The main language comes first, so its cover wins.
            $ids = array_values(array_unique([(int) $main->ID, ...array_map(fn (stdClass $row): int => (int) $row->ID, array_values($group))]));
            $covers = array_filter(array_map(fn (int $id): ?string => $files[(int) ($thumbnails[$id] ?? 0)] ?? null, $ids));
            $date = str_starts_with((string) $main->post_date_gmt, '0000') ? null : CarbonImmutable::parse($main->post_date_gmt, 'UTC');

            return new SourcePost(
                key: (string) $main->ID,
                isPublished: in_array($main->post_status, ['publish', 'future'], true) && (string) $main->post_password === '',
                publishAt: $date,
                createdAt: $date,
                authorEmail: $emails[(int) $main->post_author] ?? null,
                coverUrl: array_first($covers),
                categoryKeys: $this->keysOf($ids, $categories),
                tagKeys: $this->keysOf($ids, $tags),
                fields: array_map(fn (stdClass $row): array => [
                    'title' => (string) $row->post_title,
                    'slug' => (string) $row->post_name,
                    'excerpt' => (string) $row->post_excerpt,
                    'body' => (string) $row->post_content,
                ], $group),
            );
        }, $groups);
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, list<string>>  $keysByPost
     * @return list<string>
     */
    private function keysOf(array $ids, array $keysByPost): array
    {
        return array_values(array_unique(array_merge(...array_map(fn (int $id): array => $keysByPost[$id] ?? [], $ids))));
    }

    /**
     * @param  non-empty-array<string, stdClass>  $group
     */
    private function main(array $group, string $default): stdClass
    {
        return $group[$default] ?? array_first($group);
    }

    /**
     * @param  non-empty-array<string, stdClass>  $group
     */
    private function key(array $group, string $default, string $column): string
    {
        return (string) $this->main($group, $default)->{$column};
    }

    /**
     * @return array<int, string> attachment id => address
     */
    private function attachmentUrls(): array
    {
        $uploads = rtrim((string) $this->adapter->option('siteurl'), '/').'/wp-content/uploads/';

        return array_map(fn (string $file): string => $uploads.ltrim($file, '/'), $this->adapter->postMeta('_wp_attached_file'));
    }
}
