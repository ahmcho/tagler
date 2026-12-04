<?php

namespace App\Modules\Pages\Services;

use App\Modules\Pages\Models\PageTranslation;
use App\Modules\Pages\Resources\PublicPageResource;
use App\Modules\Pages\Services\Contracts\PublicPagePropsContract;

/**
 * Builds the public props from the database. It is the inner part of the cache decorator, and preview uses it
 * directly so a preview always shows the saved version.
 */
class PublicPagePropsBuilder implements PublicPagePropsContract
{
    public function forTranslation(PageTranslation $translation): array
    {
        $translation->page?->loadMissing(['seoMeta.ogImage', 'seoMeta.twitterImage']);

        return [
            'page' => PublicPageResource::make($translation)->resolve(),
            'body' => $translation->renderedBody(),
        ];
    }
}
