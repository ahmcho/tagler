<?php

namespace Tagler\Modules\Pages\Concerns;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Support\PageHtmlSanitizer;
use Tagler\Modules\Pages\Support\PagePath;

/**
 * Writes translations and their meta, and keeps their paths in each locale. Used by PageService.
 */
trait HasPageTranslations
{
    /**
     * Writes the translations sent for the page in one sync, so the change is logged once. A locale with a blank
     * title or slug is removed, with its meta.
     *
     * @param  array<string, array<string, mixed>>  $translations
     */
    private function syncTranslations(Page $page, ?Page $parent, array $translations): void
    {
        $active = $this->activeTranslations($translations);
        $removed = $this->removedLocales($page, $active);
        $byLocale = array_fill_keys($removed, ['title' => null]);

        foreach ($active as $locale => $translation) {
            $byLocale[$locale] = $this->translationAttributes($translation, $this->freePath($page, $parent, (string) $locale, $translation));
        }

        $page->syncTranslations($byLocale);

        foreach ($removed as $locale) {
            $this->seoMetaRepository->deleteFor($page, $locale);
        }

        foreach ($active as $locale => $translation) {
            if (is_array($translation['meta'] ?? null)) {
                $this->seoMetaRepository->saveFor($page, (string) $locale, $translation['meta']);
            }
        }
    }

    /**
     * A translation is active when it has both a title and a slug.
     *
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    private function activeTranslations(array $translations): array
    {
        return array_filter(
            $translations,
            fn (array $translation): bool => filled($translation['title'] ?? null) && filled($translation['slug'] ?? null),
        );
    }

    /**
     * The saved locales the payload no longer sends. A locale that a child page still uses cannot be removed.
     *
     * @param  array<string, array<string, mixed>>  $active
     * @return array<int, string>
     */
    private function removedLocales(Page $page, array $active): array
    {
        $removed = array_values(array_diff($page->load('translations')->availableLocales(), array_keys($active)));

        foreach ($removed as $locale) {
            if ($this->hasDescendantTranslation($page, $locale)) {
                throw ValidationException::withMessages([
                    "translations.{$locale}.slug" => __('pages.errors.locale_used_by_children', ['locale' => $locale]),
                ]);
            }
        }

        return $removed;
    }

    /**
     * The path of the translation, when no other page uses it in that locale.
     *
     * @param  array<string, mixed>  $translation
     */
    private function freePath(Page $page, ?Page $parent, string $locale, array $translation): PagePath
    {
        $path = $this->translationPath($page, $parent, $locale, $translation);

        if ($this->pageRepository->pathIsTaken($locale, $path->value, $page->id)) {
            throw ValidationException::withMessages([
                "translations.{$locale}.slug" => __('pages.errors.path_taken', ['path' => $path->value]),
            ]);
        }

        return $path;
    }

    /**
     * The homepage always sits at the root path. Other pages get a path under their parent.
     *
     * @param  array<string, mixed>  $translation
     */
    private function translationPath(Page $page, ?Page $parent, string $locale, array $translation): PagePath
    {
        return $page->is_homepage
            ? PagePath::homepage()
            : $this->pathUnder($parent, $locale, (string) $translation['slug']);
    }

    /**
     * @param  array<string, mixed>  $translation
     * @return array<string, mixed>
     */
    private function translationAttributes(array $translation, PagePath $path): array
    {
        return [
            'title' => $translation['title'],
            'subtitle' => $translation['subtitle'] ?? null,
            'slug' => $translation['slug'],
            'path' => $path->value,
            'body' => $this->cleanBody($translation['body'] ?? null, $this->bodyFormatOf($translation)),
            'body_format' => $this->bodyFormatOf($translation),
        ];
    }

    /**
     * The format sent by the form. Anything unknown is stored as HTML.
     *
     * @param  array<string, mixed>  $translation
     */
    private function bodyFormatOf(array $translation): BodyFormatEnum
    {
        return BodyFormatEnum::tryFrom((string) ($translation['body_format'] ?? '')) ?? BodyFormatEnum::Html;
    }

    /**
     * HTML from the editor is sanitised before it is stored, so the public page renders it as is.
     * Markdown is stored as written and rendered when the page is shown.
     */
    private function cleanBody(?string $body, BodyFormatEnum $format): ?string
    {
        if (! filled($body)) {
            return null;
        }

        return $format === BodyFormatEnum::Markdown
            ? $body
            : app(PageHtmlSanitizer::class)->sanitize($body);
    }

    /**
     * The path of a page placed under this parent, in one locale. A page with
     * no parent sits at the top level, so its path is only its slug.
     */
    private function pathUnder(?Page $parent, string $locale, string $slug): PagePath
    {
        $base = PagePath::homepage();

        if ($parent !== null) {
            $parentTranslation = $parent->loadMissing('translations')->translationFor($locale);

            if ($parentTranslation === null) {
                throw ValidationException::withMessages([
                    "translations.{$locale}.slug" => __('pages.errors.parent_not_in_locale', ['locale' => $locale]),
                ]);
            }

            $base = $this->pathOf((string) $parentTranslation->path);
        }

        $path = $base->child($slug, $this->maxDepth());

        if ($path === null) {
            throw ValidationException::withMessages([
                "translations.{$locale}.slug" => __('pages.errors.invalid_slug'),
            ]);
        }

        return $path;
    }

    private function pathOf(string $storedPath): PagePath
    {
        return PagePath::parse($storedPath, $this->maxDepth())
            ?? throw new InvalidArgumentException("Stored path [{$storedPath}] is invalid.");
    }

    private function findParent(?int $parentId): ?Page
    {
        return $parentId === null ? null : $this->pageRepository->findOptional($parentId);
    }

    /**
     * A page cannot move under itself or under one of its own descendants.
     */
    private function assertNotUnderItself(Page $page, ?Page $parent): void
    {
        for ($ancestor = $parent; $ancestor !== null; $ancestor = $ancestor->parent) {
            if ($ancestor->is($page)) {
                throw ValidationException::withMessages([
                    'parent_id' => __('pages.errors.parent_is_descendant'),
                ]);
            }
        }
    }

    private function hasDescendantTranslation(Page $page, string $locale): bool
    {
        foreach ($this->pageRepository->childrenOf($page) as $child) {
            if ($child->load('translations')->translationFor($locale) !== null || $this->hasDescendantTranslation($child, $locale)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Child paths depend on the parent path in each locale, so a moved or
     * renamed page updates every page below it.
     */
    private function refreshDescendantPaths(Page $page): void
    {
        foreach ($this->pageRepository->childrenOf($page) as $child) {
            $paths = [];

            foreach ($child->load('translations')->availableLocales() as $locale) {
                if ($page->translationFor($locale) === null) {
                    continue;
                }

                $path = $this->pathUnder($page, $locale, (string) $child->translationFor($locale)?->slug)->value;

                if ($path !== $child->translationFor($locale)?->path) {
                    $paths[$locale] = ['path' => $path];
                }
            }

            if ($paths !== []) {
                $child->syncTranslations($paths);
            }

            $this->refreshDescendantPaths($child);
        }
    }

    private function maxDepth(): int
    {
        return (int) config('modules.pages.max_depth');
    }
}
