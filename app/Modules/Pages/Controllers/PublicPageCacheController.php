<?php

namespace App\Modules\Pages\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pages\Support\PublicPageCache;
use Illuminate\Http\RedirectResponse;

class PublicPageCacheController extends Controller
{
    public function __invoke(PublicPageCache $cache): RedirectResponse
    {
        $cache->flushAll();

        return back()->with('status', __('pages.messages.cache_cleared'));
    }
}
