<?php

namespace Tagler\Modules\Pages\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Tagler\Modules\Pages\Support\PublicPageCache;

class PublicPageCacheController extends Controller
{
    public function __invoke(PublicPageCache $cache): RedirectResponse
    {
        $cache->flushAll();

        return back()->with('status', __('pages.messages.cache_cleared'));
    }
}
