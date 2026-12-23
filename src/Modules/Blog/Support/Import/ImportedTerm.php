<?php

namespace Tagler\Modules\Blog\Support\Import;

/**
 * A category or a tag that is ready to save.
 */
final readonly class ImportedTerm
{
    /**
     * @param  array<string, array{name: string, slug: string}>  $translations  CMS locale => values
     */
    public function __construct(
        public string $key,
        public ?string $parentKey,
        public array $translations,
    ) {}
}
