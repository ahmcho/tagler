<?php

namespace Tagler\Modules\Pages\Services;

use Tagler\Modules\Pages\Services\Contracts\PublicPagePropsContract;
use Tagler\Modules\Pages\Support\PublicPageCache;
use Tagler\Modules\Translation\Support\LocalizedRecord;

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

    public function forTranslation(LocalizedRecord $translation): array
    {
        /** @var array{page: array<string, mixed>, body: string|null} $props */
        $props = $this->cache->remember(
            $translation->owner->getKey(),
            $translation->locale,
            fn (): array => $this->inner->forTranslation($translation),
        );

        return $props;
    }
}
