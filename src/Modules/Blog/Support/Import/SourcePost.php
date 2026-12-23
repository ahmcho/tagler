<?php

namespace Tagler\Modules\Blog\Support\Import;

use Carbon\CarbonImmutable;

/**
 * A post as the old site has it, with HTML bodies.
 */
final readonly class SourcePost
{
    /**
     * @param  list<string>  $categoryKeys
     * @param  list<string>  $tagKeys
     * @param  array<string, array{title: string, slug: string, excerpt: string, body: string}>  $fields  old language code => values
     */
    public function __construct(
        public string $key,
        public bool $isPublished,
        public ?CarbonImmutable $publishAt,
        public ?CarbonImmutable $createdAt,
        public ?string $authorEmail,
        public ?string $coverUrl,
        public array $categoryKeys,
        public array $tagKeys,
        public array $fields,
    ) {}
}
