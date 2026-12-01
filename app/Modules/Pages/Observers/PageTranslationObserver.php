<?php

namespace App\Modules\Pages\Observers;

use App\Modules\Pages\Models\PageTranslation;
use App\Modules\Pages\Support\PublicPageCache;

/**
 * A translation also changes the canonical address of the other locales, so each save clears every locale of its page.
 */
class PageTranslationObserver
{
    public function __construct(private readonly PublicPageCache $cache) {}

    public function saved(PageTranslation $translation): void
    {
        $this->cache->forgetPage($translation->page_id);
    }

    public function deleted(PageTranslation $translation): void
    {
        $this->cache->forgetPage($translation->page_id);
    }
}
