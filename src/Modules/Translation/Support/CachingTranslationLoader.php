<?php

namespace Tagler\Modules\Translation\Support;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tagler\Modules\Translation\Enums\TranslationGroupEnum;

/**
 * Decorator around another Loader that caches load() results forever,
 * keyed by locale/group/namespace. Invalidation is precise (one lang+group
 * at a time) rather than a blanket flush. See TranslationObserver.
 */
class CachingTranslationLoader implements Loader
{
    // a token that changes after every write, so long-lived processes (Octane, queue:work) notice it
    private const string VERSION_KEY = 'translations:version';

    private ?string $seenVersion = null;

    public function __construct(
        private readonly Loader $inner,
        private readonly Application $app,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function load($locale, $group, $namespace = null): array
    {
        return Cache::rememberForever(
            $this->cacheKey(locale: $locale, group: $group, namespace: $namespace),
            fn () => $this->inner->load($locale, $group, $namespace),
        );
    }

    /**
     * Invalidates the cached array for one locale+group, and resets the
     * resolved Translator so it re-reads on next use. Other processes pick the
     * change up through refreshIfChanged().
     */
    public function forgetGroup(string $locale, string $group, ?string $namespace = null): void
    {
        $this->forgetCachedGroup(locale: $locale, group: $group, namespace: $namespace);
        $this->renewVersion();
    }

    /**
     * Invalidates every configured locale+group pair. For bulk writes (for
     * example an upsert) that bypass Eloquent events.
     */
    public function forgetAll(): void
    {
        foreach (config('app.supported_locales') as $locale) {
            foreach (TranslationGroupEnum::cases() as $group) {
                $this->forgetCachedGroup(locale: $locale['code'], group: $group->value);
            }
        }

        $this->renewVersion();
    }

    /**
     * Clears the translator's loaded groups when another process changed a
     * translation since this process last checked. Call it before each request
     * and job: an Octane or queue:work process keeps the translator in memory.
     */
    public function refreshIfChanged(): void
    {
        $version = (string) Cache::get(self::VERSION_KEY, '');

        if ($version === $this->seenVersion) {
            return;
        }

        $this->seenVersion = $version;
        $this->app->make('translator')->setLoaded([]);
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->inner->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->inner->addJsonPath($path);
    }

    /**
     * @return array<string, string>
     */
    public function namespaces(): array
    {
        return $this->inner->namespaces();
    }

    private function forgetCachedGroup(string $locale, string $group, ?string $namespace = null): void
    {
        Cache::forget($this->cacheKey(locale: $locale, group: $group, namespace: $namespace));
        $this->app->forgetInstance('translator');
    }

    private function renewVersion(): void
    {
        Cache::forever(self::VERSION_KEY, Str::uuid()->toString());
    }

    /**
     * Laravel's Translator calls the loader with namespace '*' for the
     * default group, so match that here.
     */
    private function cacheKey(string $locale, string $group, ?string $namespace): string
    {
        return "translations:loaded:{$locale}:{$group}:".($namespace ?? '*');
    }
}
