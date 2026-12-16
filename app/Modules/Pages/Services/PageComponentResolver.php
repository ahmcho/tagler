<?php

namespace App\Modules\Pages\Services;

use App\Modules\Pages\Models\Page;

/**
 * Names how a public page renders. The homepage uses the theme's `home` template, and every other page renders its
 * layout. The React views are the fallback when the active theme lacks that source.
 */
class PageComponentResolver
{
    public const string PAGE_VIEW = 'pages/public/show';

    public const string NOT_FOUND_VIEW = 'pages/public/not-found';

    public const string NOT_FOUND_TEMPLATE = '404';

    /**
     * The theme template key for a page: `home` for the homepage, otherwise `page`.
     */
    public function templateFor(Page $page): string
    {
        return $page->is_homepage ? 'home' : 'page';
    }
}
