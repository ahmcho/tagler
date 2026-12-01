<?php

namespace App\Modules\Pages\Services;

use App\Modules\Pages\Models\PageTranslation;
use App\Modules\Pages\Services\Contracts\PublicPagePropsContract;
use App\Modules\Pages\Support\PublicPageCache;

/**
 * Decorator around the props builder. The first request for a page and locale builds the props, and later
 * requests read them from the cache. Liveness, the component choice and child pages are never cached: the
 * controller checks them on every request.
 */
final class CachingPublicPageProps implements PublicPagePropsContract
{
    public function __construct(
        private readonly PublicPagePropsContract $inner,
        private readonly PublicPageCache $cache,
    ) {}

    public function forTranslation(PageTranslation $translation): array
    {
        /** @var array{page: array<string, mixed>, body: string|null} $props */
        $props = $this->cache->remember(
            $translation->page_id,
            $translation->locale,
            fn (): array => $this->inner->forTranslation($translation),
        );

        return $props;
    }
}
