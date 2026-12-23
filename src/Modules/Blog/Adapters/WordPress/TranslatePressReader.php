<?php

namespace Tagler\Modules\Blog\Adapters\WordPress;

use Closure;
use stdClass;
use Tagler\Modules\Blog\Adapters\Contracts\WordPressTranslationReaderContract;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;
use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;

/**
 * TranslatePress saves separate strings from the rendered page, not posts. Each text between two HTML tags is looked
 * up in the dictionary. Text without a match stays in the default language.
 */
class TranslatePressReader implements WordPressTranslationReaderContract
{
    /** @var array<string, array<string, string>>|null language => original => translated */
    private ?array $dictionaries = null;

    public function __construct(private readonly WordPressAdapter $adapter) {}

    public function plugin(): BlogImportPluginEnum
    {
        return BlogImportPluginEnum::TranslatePress;
    }

    public function isPresent(): bool
    {
        return ($this->adapter->arrayOption('trp_settings')['default-language'] ?? '') !== '' && array_filter($this->dictionaries()) !== [];
    }

    public function defaultLanguage(): string
    {
        return (string) ($this->adapter->arrayOption('trp_settings')['default-language'] ?? 'en_US');
    }

    public function languages(): array
    {
        $languages = (array) ($this->adapter->arrayOption('trp_settings')['translation-languages'] ?? []);

        return array_values(array_unique([$this->defaultLanguage(), ...array_filter($languages, is_string(...))]));
    }

    public function posts(array $rows, Closure $toHtml): array
    {
        $slugs = [];

        foreach (array_keys($this->dictionaries()) as $language) {
            $slugs[$language] = $this->adapter->postMeta('_trp_translated_slug_'.strtolower($language));
        }

        return array_map(function (stdClass $row) use ($slugs, $toHtml): array {
            $row->post_content = $toHtml((string) $row->post_content);
            $group = [$this->defaultLanguage() => $row];

            foreach ($this->dictionaries() as $language => $dictionary) {
                $copy = clone $row;
                $copy->post_title = $this->translate((string) $row->post_title, $dictionary);
                $copy->post_content = $this->translate($row->post_content, $dictionary);
                $copy->post_excerpt = $this->translate((string) $row->post_excerpt, $dictionary);
                $copy->post_name = $slugs[$language][$row->ID] ?? $row->post_name;

                if ([$copy->post_title, $copy->post_content] !== [$row->post_title, $row->post_content]) {
                    $group[$language] = $copy;
                }
            }

            return $group;
        }, $rows);
    }

    public function terms(array $rows, string $taxonomy): array
    {
        return array_map(function (stdClass $row): array {
            $group = [$this->defaultLanguage() => $row];

            foreach ($this->dictionaries() as $language => $dictionary) {
                $name = $this->translate((string) $row->name, $dictionary);

                if ($name !== $row->name) {
                    $group[$language] = clone $row;
                    $group[$language]->name = $name;
                }
            }

            return $group;
        }, $rows);
    }

    /**
     * @param  array<string, string>  $dictionary
     */
    private function translate(string $html, array $dictionary): string
    {
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];

        foreach ($parts as $index => $part) {
            $translated = str_starts_with($part, '<') ? null : ($dictionary[$this->normalize($part)] ?? null);

            if ($translated !== null) {
                preg_match('/^(\s*).*?(\s*)$/su', $part, $spaces);
                $parts[$index] = ($spaces[1] ?? '').$translated.($spaces[2] ?? '');
            }
        }

        return implode('', $parts);
    }

    /**
     * The rendered page has curly quotes and long dashes where the stored text has plain ones.
     */
    private function normalize(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5);
        $text = strtr($text, ['‘' => "'", '’' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '…' => '...', "\u{a0}" => ' ']);
        $text = (string) preg_replace('/-{2,3}/', '-', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function dictionaries(): array
    {
        if ($this->dictionaries !== null) {
            return $this->dictionaries;
        }

        $this->dictionaries = [];

        foreach (array_diff($this->languages(), [$this->defaultLanguage()]) as $language) {
            foreach ($this->adapter->dictionary($this->defaultLanguage(), $language) as $original => $translated) {
                $this->dictionaries[$language][$this->normalize((string) $original)] = $translated;
            }
        }

        return $this->dictionaries;
    }
}
