<?php

namespace Tagler\Modules\Blog\Support\Import;

use Illuminate\Support\Str;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Support\PageHtmlSanitizer;

/**
 * Makes the records of any old site fit the rules of the CMS: its locales, slugs, lengths and safe HTML. Each record
 * gets every CMS locale. A language that the old site does not have is copied from its default language.
 */
class BlogImportNormalizer
{
    public function __construct(private readonly PageHtmlSanitizer $sanitizer) {}

    public function normalize(SourceBlog $source, OldSiteUrls $urls): ImportedBlog
    {
        $skipped = [];
        $categories = $this->terms('category', $source->categories, $source->defaultLanguage, $skipped);
        $tags = $this->terms('tag', $source->tags, $source->defaultLanguage, $skipped);
        $posts = $this->posts($source, $urls, $skipped);

        $locales = array_filter(array_map($this->localeOf(...), $source->languages));

        return new ImportedBlog(
            source: $source,
            categories: $categories,
            tags: $tags,
            posts: $posts,
            skipped: $skipped,
            skippedLanguages: array_values(array_filter($source->languages, fn (string $language): bool => $this->localeOf($language) === null)),
            copiedLocales: array_values(array_diff(LocaleEnum::codes(), $locales)),
        );
    }

    /**
     * @param  list<SourceTerm>  $terms
     * @param  list<array{type: string, id: string, reason: string}>  $skipped
     * @return list<ImportedTerm>
     */
    private function terms(string $type, array $terms, string $defaultLanguage, array &$skipped): array
    {
        $usedSlugs = [];
        $imported = [];

        foreach ($terms as $term) {
            $fields = array_map(fn (array $values): array => [...$values, 'name' => $this->line($values['name'])], $term->fields);
            $byLocale = $this->byLocale($fields, 'name', $defaultLanguage);

            if ($byLocale === []) {
                $skipped[] = ['type' => $type, 'id' => $term->key, 'reason' => $this->skipReason($fields, 'name')];

                continue;
            }

            $translations = [];

            foreach ($byLocale as $locale => $values) {
                $usedSlugs[$locale] ??= [];
                $translations[$locale] = [
                    'name' => $values['name'],
                    'slug' => $this->slug($values['slug'], $values['name'], $type.'-'.$term->key, $usedSlugs[$locale]),
                ];
            }

            $imported[] = new ImportedTerm($term->key, $term->parentKey, $translations);
        }

        return $imported;
    }

    /**
     * @param  list<array{type: string, id: string, reason: string}>  $skipped
     * @return list<ImportedPost>
     */
    private function posts(SourceBlog $source, OldSiteUrls $urls, array &$skipped): array
    {
        $usedSlugs = [];
        $imported = [];

        foreach ($source->posts as $post) {
            $fields = array_map(fn (array $values): array => [...$values, 'title' => $this->line($values['title'])], $post->fields);
            $byLocale = $this->byLocale($fields, 'title', $source->defaultLanguage);

            if ($byLocale === []) {
                $skipped[] = ['type' => 'post', 'id' => $post->key, 'reason' => $this->skipReason($fields, 'title')];

                continue;
            }

            $translations = [];

            foreach ($byLocale as $locale => $values) {
                $usedSlugs[$locale] ??= [];
                $translations[$locale] = array_filter([
                    'title' => $values['title'],
                    'slug' => $this->slug($values['slug'], $values['title'], 'post-'.$post->key, $usedSlugs[$locale]),
                    'excerpt' => $this->line($values['excerpt'], (int) config('modules.blog.excerpt_max_length')),
                    'body' => $this->body($values['body'], $urls),
                    'body_format' => BodyFormatEnum::Html->value,
                ], filled(...));
            }

            // The linked posts are the same in every language. The ones of the default language come first.
            $defaultLocale = $this->localeOf($source->defaultLanguage) ?? LocaleEnum::default();
            $bodies = array_column([$defaultLocale => $byLocale[$defaultLocale]] + $byLocale, 'body');

            $imported[] = new ImportedPost(
                status: match (true) {
                    ! $post->isPublished => PostStatusEnum::Draft,
                    $post->publishAt?->isFuture() ?? false => PostStatusEnum::Scheduled,
                    default => PostStatusEnum::Published,
                },
                publishAt: $post->publishAt,
                createdAt: $post->createdAt,
                authorEmail: $post->authorEmail,
                coverUrl: $post->coverUrl === null ? null : $urls->absolute($post->coverUrl),
                categoryKeys: $post->categoryKeys,
                tagKeys: $post->tagKeys,
                socialPosts: SocialEmbeds::find($bodies),
                translations: $translations,
            );
        }

        return $imported;
    }

    /**
     * The values of every CMS locale. Empty when the required field is missing, or exists only in languages that the
     * CMS does not have. The default language is the exception, because the whole old site can be in such a language.
     *
     * @param  array<string, array<string, string>>  $fields  old language code => values
     * @return array<string, array<string, string>>
     */
    private function byLocale(array $fields, string $required, string $defaultLanguage): array
    {
        $complete = array_filter($fields, fn (array $values): bool => filled($values[$required]));

        if ($complete === []) {
            return [];
        }

        // The default language comes first, so it wins when two old languages map to one locale, such as en_US and en_GB.
        $complete = array_intersect_key([$defaultLanguage => true], $complete) === []
            ? $complete
            : [$defaultLanguage => $complete[$defaultLanguage]] + $complete;
        $known = [];

        foreach ($complete as $language => $values) {
            $locale = $this->localeOf((string) $language);

            if ($locale !== null) {
                $known[$locale] ??= $values;
            }
        }

        $fallback = $complete[$defaultLanguage] ?? array_first($known);

        if ($fallback === null) {
            return [];
        }

        return array_map(fn (?array $values): array => $values ?? $fallback, [...array_fill_keys(LocaleEnum::codes(), null), ...$known]);
    }

    /**
     * @param  array<string, array<string, string>>  $fields
     */
    private function skipReason(array $fields, string $required): string
    {
        return array_filter(array_column($fields, $required), filled(...)) === [] ? 'missing_'.$required : 'unsupported_language';
    }

    /**
     * `en_US`, `en-gb` and `EN` are all `en`. Some old sites use the three-letter codes `aze` and `rus`. Null when the
     * CMS does not have the language.
     */
    private function localeOf(string $language): ?string
    {
        $code = strtolower((string) preg_replace('/[_-].*$/', '', $language));

        $code = match ($code) {
            'aze' => LocaleEnum::Az->value,
            'rus' => LocaleEnum::Ru->value,
            default => $code,
        };

        return LocaleEnum::isSupported($code) ? $code : null;
    }

    /**
     * One line of plain text.
     */
    private function line(string $text, int $maxLength = 255): string
    {
        $text = Str::squish(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));

        return mb_strlen($text) > $maxLength ? rtrim(mb_substr($text, 0, $maxLength - 1)).'…' : $text;
    }

    /**
     * A slug in the CMS pattern that no other record of the same type and locale has.
     *
     * @param  array<string, true>  $used
     */
    private function slug(string $slug, string $title, string $fallback, array &$used): string
    {
        // WordPress stores letters outside ASCII percent-encoded.
        $base = Str::slug(rawurldecode($slug)) ?: (Str::slug($title) ?: $fallback);
        $base = rtrim(substr($base, 0, 240), '-');
        $unique = $base;

        for ($number = 2; isset($used[$unique]); $number++) {
            $unique = $base.'-'.$number;
        }

        $used[$unique] = true;

        return $unique;
    }

    private function body(string $html, OldSiteUrls $urls): string
    {
        // The sizes of one image in `srcset` would still load from the old site.
        $html = (string) preg_replace('/\s(?:srcset|sizes)=(?:"[^"]*"|\'[^\']*\')/i', '', $html);

        return trim(ContentImages::map($this->sanitizer->sanitize($html), $urls->absolute(...)));
    }
}
