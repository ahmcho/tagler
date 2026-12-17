<?php

namespace Tagler\Modules\Pages\Services;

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
        $translation->owner->loadMissing(['seoMeta.ogImage', 'seoMeta.twitterImage']);

        return [
            'page' => PublicPageResource::make($translation)->resolve(),
            'body' => $translation->owner->renderedBody($translation->locale),
        ];
    }
}
