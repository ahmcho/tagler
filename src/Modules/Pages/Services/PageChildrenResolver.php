<?php

namespace Tagler\Modules\Pages\Services;

use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Repositories\Contracts\PageRepositoryContract;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Translation\Support\LocalizedRecord;

/**
 * Lists the live child pages of a page in one locale, sorted by title. Children
 * without a translation in that locale are left out, as the public site does.
 */
class PageChildrenResolver
{
    public function __construct(private readonly PageRepositoryContract $pages) {}

    /**
     * @return array<int, array{title: string, url: string}>
     */
    public function forTranslation(LocalizedRecord $translation): array
    {
        $page = $translation->owner;

        if (! $page instanceof Page) {
            return [];
        }

        $locale = $translation->locale;

        return $this->pages->liveChildrenOf($page, $locale, LocalDateFormatter::now())
            ->sortBy(fn (Page $child): string => (string) $child->translationFor($locale)?->title, SORT_NATURAL | SORT_FLAG_CASE)
            ->take((int) config('modules.pages.children.limit'))
            ->map(fn (Page $child): array => [
                'title' => (string) $child->translationFor($locale)?->title,
                'url' => '/'.$locale.'/'.$child->translationFor($locale)?->path,
            ])
            ->values()
            ->all();
    }
}
