<?php

namespace Tagler\Modules\Blog\Support\Import;

use Tagler\Modules\Blog\Enums\BlogImportPluginEnum;

/**
 * Everything read from the old site, in one shape for every source.
 *
 * ponytail: the whole blog is in memory. Read in chunks if a blog does not fit in the 512 MB of the worker.
 */
final readonly class SourceBlog
{
    /**
     * @param  list<string>  $languages  old language codes
     * @param  list<SourceTerm>  $categories  in display order
     * @param  list<SourceTerm>  $tags
     * @param  list<SourcePost>  $posts
     * @param  string|null  $homeUrl  the address the old site uses for itself in its content
     */
    public function __construct(
        public BlogImportPluginEnum $plugin,
        public string $defaultLanguage,
        public array $languages,
        public array $categories,
        public array $tags,
        public array $posts,
        public ?string $homeUrl = null,
    ) {}
}
