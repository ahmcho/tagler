<?php

namespace Tagler\Modules\Pages\Services;

use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Resources\PublicPageResource;
use Tagler\Modules\Pages\Services\Contracts\PublicPagePropsContract;
use Tagler\Modules\Translation\Support\LocalizedRecord;

/**
 * Builds the public props from the database. It is the inner part of the cache decorator, and preview uses it
 * directly so a preview always shows the saved version.
 */
class PublicPagePropsBuilder implements PublicPagePropsContract
{
    public function forTranslation(LocalizedRecord $translation): array
    {
        /** @var Page $page */
        $page = $translation->owner;
        $page->loadMissing(['seoMeta.ogImage', 'seoMeta.twitterImage']);

        return [
            'page' => PublicPageResource::make($translation)->resolve(),
            'body' => $page->renderedBody($translation->locale),
        ];
    }
}
