<?php

namespace Tagler\Modules\Pages\Services;

use Tagler\Modules\Pages\Models\Page;

/**
 * Names how a public page renders. The homepage uses the theme's `home` template, and every other page renders its
 * layout.
 */
class PageComponentResolver
{
    public const string NOT_FOUND_TEMPLATE = '404';

    /**
     * The theme template key for a page: `home` for the homepage, otherwise `page`.
     */
    public function templateFor(Page $page): string
    {
        return $page->is_homepage ? 'home' : 'page';
    }
}
