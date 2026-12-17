<?php

namespace Tagler\Modules\Pages\Services\Contracts;

use Tagler\Modules\Translation\Support\LocalizedRecord;

interface PublicPagePropsContract
{
    /**
     * The props a public page renders from one locale of a page: its `page` data and its sanitised `body`. The owner
     * page needs its translations loaded. The result never depends on the request, so it can be cached.
     *
     * @return array{page: array<string, mixed>, body: string|null}
     */
    public function forTranslation(LocalizedRecord $translation): array;
}
