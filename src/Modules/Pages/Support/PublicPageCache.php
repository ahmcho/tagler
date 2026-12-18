<?php

namespace Tagler\Modules\Pages\Support;

use App\Enums\CacheKeyEnum;
use Closure;
use Illuminate\Support\Facades\Cache;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/**
 * Stores the public props of a page, one entry per page and locale. Entries never expire on their own. They are
 * removed when the page changes, and every entry is renewed at once when the global version changes. The
 * version works on every cache store, including `database`, which has no tags.
 */
final class PublicPageCache
{
    /**
     * @param  Closure(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    public function remember(int $pageId, string $locale, Closure $callback): array
    {
        /** @var array<string, mixed> $props */
        $props = Cache::rememberForever($this->key($pageId, $locale), $callback);

        return $props;
    }

    /**
     * Removes the stored props of a page in every supported locale.
     */
    public function forgetPage(int $pageId): void
    {
        foreach (LocaleEnum::codes() as $locale) {
            Cache::forget($this->key($pageId, $locale));
        }
    }

    /**
     * Invalidates the props of every page at once. The admin "clear cache" button calls this.
     */
    public function flushAll(): void
    {
        Cache::forever(CacheKeyEnum::PagesPublicVersion, $this->version() + 1);
    }

    private function key(int $pageId, string $locale): string
    {
        return CacheKeyEnum::PagesPublic->value.".{$this->version()}.{$pageId}.{$locale}";
    }

    private function version(): int
    {
        return (int) Cache::rememberForever(CacheKeyEnum::PagesPublicVersion, fn (): int => 1);
    }
}
