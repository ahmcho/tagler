<?php

namespace Tagler\Modules\Blog\Factories;

use Illuminate\Database\Connection;
use Tagler\Modules\Blog\Adapters\OctoberAdapter;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Strategies\Contracts\BlogImportStrategyContract;
use Tagler\Modules\Blog\Strategies\OctoberImportStrategy;
use Tagler\Modules\Blog\Strategies\WordPressImportStrategy;

/**
 * Turns the chosen source into its strategy, with the adapter that reads its tables.
 */
class BlogImportStrategyFactory
{
    public function __construct(private readonly WordPressTranslationReaderFactory $readers) {}

    public function make(BlogImportSourceEnum $source, Connection $connection): BlogImportStrategyContract
    {
        return match ($source) {
            BlogImportSourceEnum::October => new OctoberImportStrategy(new OctoberAdapter($connection)),
            BlogImportSourceEnum::WordPress => new WordPressImportStrategy(new WordPressAdapter($connection), $this->readers),
        };
    }
}
