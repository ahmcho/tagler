<?php

namespace Tagler\Modules\Blog\Support\Import;

/**
 * A category or a tag as the old site has it.
 */
final readonly class SourceTerm
{
    /**
     * @param  array<string, array{name: string, slug: string}>  $fields  old language code => values
     */
    public function __construct(
        public string $key,
        public ?string $parentKey,
        public array $fields,
    ) {}
}
