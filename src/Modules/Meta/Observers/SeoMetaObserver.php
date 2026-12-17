<?php

namespace Tagler\Modules\Meta\Observers;

use Tagler\Modules\Meta\Contracts\SeoMetableContract;
use Tagler\Modules\Meta\Models\SeoMeta;

/**
 * Tells the owner that its meta changed, so the owner clears its cache.
 */
class SeoMetaObserver
{
    public function saved(SeoMeta $meta): void
    {
        $this->notifyOwner($meta);
    }

    public function deleted(SeoMeta $meta): void
    {
        $this->notifyOwner($meta);
    }

    private function notifyOwner(SeoMeta $meta): void
    {
        $owner = $meta->metable;

        if ($owner instanceof SeoMetableContract) {
            $owner->seoMetaChanged();
        }
    }
}
