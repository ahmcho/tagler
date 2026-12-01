<?php

namespace App\Modules\Pages\Services\Contracts;

use App\Modules\Pages\Models\PageTranslation;

interface PublicPagePropsContract
{
    /**
     * The props a public page renders from one translation: its `page` data and its sanitised `body`. The
     * translation's `page` relation must be set. The result never depends on the request, so it can be cached.
     *
     * @return array{page: array<string, mixed>, body: string|null}
     */
    public function forTranslation(PageTranslation $translation): array;
}
