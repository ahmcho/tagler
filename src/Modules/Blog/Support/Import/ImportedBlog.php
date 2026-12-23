<?php

namespace Tagler\Modules\Blog\Support\Import;

/**
 * A blog that is ready to save, and what the analysis tells about it.
 */
final readonly class ImportedBlog
{
    /**
     * @param  list<ImportedTerm>  $categories
     * @param  list<ImportedTerm>  $tags
     * @param  list<ImportedPost>  $posts
     * @param  list<array{type: string, id: string, reason: string}>  $skipped  records that cannot be imported
     * @param  list<string>  $skippedLanguages  old languages that the CMS does not have
     * @param  list<string>  $copiedLocales  CMS locales that the old site does not have
     */
    public function __construct(
        public SourceBlog $source,
        public array $categories,
        public array $tags,
        public array $posts,
        public array $skipped,
        public array $skippedLanguages,
        public array $copiedLocales,
    ) {}
}
