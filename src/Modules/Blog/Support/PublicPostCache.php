<?php

namespace Tagler\Modules\Blog\Support;

use App\Enums\CacheKeyEnum;
use Closure;
use Illuminate\Support\Facades\Cache;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/**
 * Stores the public props of a post, one entry per post and locale, as `PublicPageCache` does for pages. Entries
 * never expire on their own. They are removed when the post changes, and every entry is renewed at once when the
 * global version changes. The view count is never stored here.
 */
final class PublicPostCache
{
    /**
     * @template TProps of array<string, mixed>
     *
     * @param  Closure(): TProps  $callback
     * @return TProps
     */
    public function remember(int $postId, string $locale, Closure $callback): array
    {
        /** @var TProps $props */
        $props = Cache::rememberForever($this->key($postId, $locale), $callback);

        return $props;
    }

    /**
     * Removes the stored props of a post in every supported locale.
     */
    public function forgetPost(int $postId): void
    {
        foreach (LocaleEnum::codes() as $locale) {
            Cache::forget($this->key($postId, $locale));
        }
    }

    /**
     * Invalidates the props of every post at once. A series or author change can touch many posts.
     */
    public function flushAll(): void
    {
        Cache::forever(CacheKeyEnum::BlogPublicVersion, $this->version() + 1);
    }

    private function key(int $postId, string $locale): string
    {
        return CacheKeyEnum::BlogPublic->value.".{$this->version()}.{$postId}.{$locale}";
    }

    private function version(): int
    {
        return (int) Cache::rememberForever(CacheKeyEnum::BlogPublicVersion, fn (): int => 1);
    }
}
