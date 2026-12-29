<?php

namespace Tagler\Modules\Blog\Support\Import;

use Carbon\CarbonImmutable;
use Tagler\Modules\Blog\Enums\PostStatusEnum;

/**
 * A post that is ready to save. Its images still have the addresses of the old site.
 */
final readonly class ImportedPost
{
    /**
     * @param  list<string>  $categoryKeys
     * @param  list<string>  $tagKeys
     * @param  list<array{network: string, url: string}>  $socialPosts
     * @param  array<string, array<string, string>>  $translations  CMS locale => field => value
     */
    public function __construct(
        public PostStatusEnum $status,
        public ?CarbonImmutable $publishAt,
        public ?CarbonImmutable $createdAt,
        public ?string $authorEmail,
        public ?string $coverUrl,
        public array $categoryKeys,
        public array $tagKeys,
        public array $socialPosts,
        public array $translations,
    ) {}
}
