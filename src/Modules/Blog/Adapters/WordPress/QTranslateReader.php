<?php

namespace Tagler\Modules\Blog\Adapters\WordPress;

use Closure;
use stdClass;
use Tagler\Modules\Blog\Adapters\Contracts\WordPressTranslationReaderContract;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;
use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;

/**
 * qTranslate saves every language in one text: `[:en]Hello[:ru]Привет[:]`, or `<!--:en-->Hello<!--:-->`.
 */
class QTranslateReader implements WordPressTranslationReaderContract
{
    /** The same three tag forms as `qtranxf_get_language_blocks()` of qTranslate-XT. */
    private const string TAG = '#(<!--:[a-z]{2,3}-->|<!--:-->|\[:[a-z]{2,3}\]|\[:\]|\{:[a-z]{2,3}\}|\{:\})#i';

    public function __construct(private readonly WordPressAdapter $adapter) {}

    public function plugin(): BlogImportPluginEnum
    {
        return BlogImportPluginEnum::QTranslate;
    }

    public function isPresent(): bool
    {
        return $this->adapter->option('qtranslate_default_language') !== null;
    }

    public function defaultLanguage(): string
    {
        return $this->adapter->option('qtranslate_default_language') ?? 'en';
    }

    public function languages(): array
    {
        $languages = array_values(array_filter($this->adapter->arrayOption('qtranslate_enabled_languages'), is_string(...)));

        return $languages === [] ? [$this->defaultLanguage()] : $languages;
    }

    public function posts(array $rows, Closure $toHtml): array
    {
        $slugs = $this->slugs($this->adapter->postMeta(...));

        return array_map(function (stdClass $row) use ($slugs, $toHtml): array {
            $titles = $this->split((string) $row->post_title);
            $bodies = $this->split((string) $row->post_content);
            $excerpts = $this->split((string) $row->post_excerpt);
            $group = [];

            foreach ($this->presentLanguages($titles, $bodies) as $language) {
                $group[$language] = clone $row;
                $group[$language]->post_title = $this->pick($titles, $language);
                $group[$language]->post_content = $toHtml($this->pick($bodies, $language));
                $group[$language]->post_excerpt = $this->pick($excerpts, $language);
                $group[$language]->post_name = $slugs[$language][$row->ID] ?? $row->post_name;
            }

            return $group;
        }, $rows);
    }

    public function terms(array $rows, string $taxonomy): array
    {
        $names = $this->adapter->arrayOption('qtranslate_term_name');
        $slugs = $this->slugs($this->adapter->termMeta(...));

        return array_map(function (stdClass $row) use ($names, $slugs): array {
            $translated = array_filter((array) ($names[$row->name] ?? []), is_string(...)) + $this->split((string) $row->name);
            $group = [];

            foreach ($this->presentLanguages($translated) as $language) {
                $group[$language] = clone $row;
                $group[$language]->name = $this->pick($translated, $language);
                $group[$language]->slug = $slugs[$language][$row->term_id] ?? $row->slug;
            }

            return $group;
        }, $rows);
    }

    /**
     * Text outside a tag belongs to every language and has the key ''.
     *
     * @return array<string, string> language => text
     */
    private function split(string $text): array
    {
        $parts = preg_split(self::TAG, $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $texts = [];
        $language = '';

        foreach ($parts as $part) {
            if (preg_match(self::TAG, $part) === 1) {
                $language = strtolower((string) preg_replace('/[^a-z]/i', '', $part));

                continue;
            }

            if ($language === '') {
                // Shared text, such as a gallery after the last block, goes to every language.
                $texts = array_map(fn (string $value): string => $value.$part, $texts);
            }

            $texts[$language] = ($texts[$language] ?? ($language === '' ? '' : ($texts[''] ?? ''))).$part;
        }

        return $texts;
    }

    /**
     * The languages that have an own text, or the default language when no text has tags.
     *
     * @param  array<string, string>  ...$texts
     * @return non-empty-list<string>
     */
    private function presentLanguages(array ...$texts): array
    {
        $languages = array_values(array_filter(array_unique(array_merge(...array_map(array_keys(...), $texts)))));

        return $languages === [] ? [$this->defaultLanguage()] : $languages;
    }

    /**
     * @param  array<string, string>  $texts
     */
    private function pick(array $texts, string $language): string
    {
        return $texts[$language] ?? $texts[$this->defaultLanguage()] ?? $texts[''] ?? '';
    }

    /**
     * @param  Closure(string): array<int, string>  $meta
     * @return array<string, array<int, string>> language => record id => slug
     */
    private function slugs(Closure $meta): array
    {
        $slugs = [];

        foreach ($this->languages() as $language) {
            $slugs[$language] = $meta('qtranslate_slug_'.$language) + $meta('_qts_slug_'.$language);
        }

        return $slugs;
    }
}
