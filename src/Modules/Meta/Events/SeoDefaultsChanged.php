<?php

namespace Tagler\Modules\Meta\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A site-wide meta value changed: the site name, the default Open Graph image or the X handle. Every owner's
 * cached meta is stale. Owner modules listen and clear their whole cache.
 */
class SeoDefaultsChanged
{
    use Dispatchable;
}
