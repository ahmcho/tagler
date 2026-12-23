<?php

namespace Tagler\Modules\Blog\Strategies\Contracts;

use Tagler\Modules\Blog\Support\Import\SourceBlog;

/**
 * Knows what the rows of one old CMS mean and returns them in the shared shape.
 */
interface BlogImportStrategyContract
{
    /**
     * Whether the database belongs to this CMS.
     */
    public function isCompatible(): bool;

    public function read(): SourceBlog;
}
