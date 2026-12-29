<?php

namespace Tagler\Modules\Blog\Strategies;

use Carbon\CarbonImmutable;
use stdClass;
use Tagler\Modules\Blog\Adapters\OctoberAdapter;
use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;
use Tagler\Modules\Blog\Strategies\Contracts\BlogImportStrategyContract;
use Tagler\Modules\Blog\Support\Import\SourceBlog;
use Tagler\Modules\Blog\Support\Import\SourcePost;
use Tagler\Modules\Blog\Support\Import\SourceTerm;
use Tagler\Modules\Pages\Support\MarkdownRenderer;

/**
 * RainLab.Blog has posts and a category tree. It has no tags and no series.
 */
class OctoberImportStrategy implements BlogImportStrategyContract
{
    public function __construct(private readonly OctoberAdapter $adapter) {}

    public function isCompatible(): bool
    {
        return $this->adapter->isCompatible();
    }

    public function read(): SourceBlog
    {
        $languages = $this->adapter->languages();
        $default = $languages[0] ?? 'en';

        return new SourceBlog(
            plugin: $languages === null ? BlogImportPluginEnum::None : BlogImportPluginEnum::RainLabTranslate,
            defaultLanguage: $default,
            languages: $languages ?? [$default],
            categories: $this->categories($default),
            tags: [],
            posts: $this->posts($default),
        );
    }

    /**
     * @return list<SourceTerm>
     */
    private function categories(string $default): array
    {
        $translations = $this->adapter->translations('Category');

        return array_map(fn (stdClass $row): SourceTerm => new SourceTerm(
            key: (string) $row->id,
            parentKey: $row->parent_id === null ? null : (string) $row->parent_id,
            fields: array_map(
                fn (array $values): array => ['name' => $values['name'], 'slug' => $values['slug']],
                $this->withTranslations($default, ['name' => (string) $row->name, 'slug' => (string) $row->slug], $translations[(int) $row->id] ?? [], 'name'),
            ),
        ), $this->adapter->categories());
    }

    /**
     * @return list<SourcePost>
     */
    private function posts(string $default): array
    {
        $translations = $this->adapter->translations('Post');
        $categories = $this->adapter->postCategories();
        $emails = $this->adapter->authorEmails();
        $covers = $this->adapter->covers();

        return array_map(function (stdClass $row) use ($default, $translations, $categories, $emails, $covers): SourcePost {
            $values = [
                'title' => (string) $row->title,
                'slug' => (string) $row->slug,
                'excerpt' => (string) $row->excerpt,
                'content' => (string) $row->content,
                'content_html' => (string) $row->content_html,
            ];

            return new SourcePost(
                key: (string) $row->id,
                isPublished: (bool) $row->published && $row->published_at !== null,
                publishAt: $this->utc($row->published_at),
                createdAt: $this->utc($row->created_at),
                authorEmail: $emails[(int) $row->user_id] ?? null,
                coverUrl: isset($covers[(int) $row->id]) ? $this->uploadPath($covers[(int) $row->id]) : null,
                categoryKeys: $categories[(int) $row->id] ?? [],
                tagKeys: [],
                fields: array_map(fn (array $fields): array => [
                    'title' => $fields['title'],
                    'slug' => $fields['slug'],
                    'excerpt' => $fields['excerpt'],
                    'body' => $this->body($fields),
                ], $this->withTranslations($default, $values, $translations[(int) $row->id] ?? [], 'title')),
            );
        }, $this->adapter->posts());
    }

    /**
     * RainLab.Translate leaves out the attributes that are not translated, and then shows the default ones. A
     * language counts only when it has its own title or name.
     *
     * @param  array<string, string>  $values
     * @param  array<string, array<string, string>>  $translations
     * @return array<string, array<string, string>>
     */
    private function withTranslations(string $default, array $values, array $translations, string $required): array
    {
        $fields = [$default => $values];

        foreach ($translations as $language => $translated) {
            if ($language === $default || blank($translated[$required] ?? null)) {
                continue;
            }

            $translated = array_filter($translated, filled(...));

            // The rendered HTML must not come from another language than the source text.
            if (isset($translated['content']) && ! isset($translated['content_html'])) {
                $translated['content_html'] = '';
            }

            $fields[$language] = [...$values, ...$translated];
        }

        return $fields;
    }

    /**
     * The rendered HTML. An old record can have only the Markdown source. The renderer escapes HTML, so the iframes go
     * after the text, where the import finds the linked posts. An iframe in a code sample is text.
     *
     * @param  array<string, string>  $fields
     */
    private function body(array $fields): string
    {
        if (filled($fields['content_html'])) {
            return $fields['content_html'];
        }

        $pattern = '~(?:```.*?```|`[^`\n]+`)(*SKIP)(*FAIL)|<iframe\b[^>]*>.*?</iframe>~is';
        preg_match_all($pattern, $fields['content'], $iframes);
        $markdown = (string) preg_replace($pattern, '', $fields['content']);

        return (blank($markdown) ? '' : app(MarkdownRenderer::class)->render($markdown)).implode('', $iframes[0]);
    }

    /**
     * OctoberCMS puts a public file in three folders named after the first nine characters of its name.
     */
    private function uploadPath(string $diskName): string
    {
        return '/storage/app/uploads/public/'.implode('/', array_slice(str_split($diskName, 3), 0, 3)).'/'.$diskName;
    }

    private function utc(?string $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value, 'UTC');
    }
}
