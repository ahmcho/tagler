<?php

namespace App\Modules\Pages\Observers;

use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Support\PublicPageCache;

class PageObserver
{
    public function __construct(private readonly PublicPageCache $cache) {}

    public function saved(Page $page): void
    {
        $this->cache->forgetPage($page->id);
    }

    public function deleted(Page $page): void
    {
        $this->cache->forgetPage($page->id);
    }
}
