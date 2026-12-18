<?php

namespace Tagler\Modules\Blog\Concerns;

use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Translation\Concerns\HasTranslations;

/**
 * Translations of a model whose values show on public posts, such as a category name or a series title. A
 * translation change clears the stored props of every post.
 */
trait HasPublicPostTranslations
{
    use HasTranslations;

    protected function translationsChanged(): void
    {
        app(PublicPostCache::class)->flushAll();
    }
}
