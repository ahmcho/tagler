<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * The old sites a blog can be imported from.
 */
enum BlogImportSourceEnum: string
{
    case October = 'october';
    case WordPress = 'wordpress';

    /**
     * The database connection to the server that holds the uploaded dumps of this system.
     */
    public function connection(): string
    {
        return "{$this->value}_connection";
    }

    /**
     * A table that only this system has, without the prefix.
     */
    public function markerTable(): string
    {
        return match ($this) {
            self::October => 'rainlab_blog_posts',
            self::WordPress => 'term_taxonomy',
        };
    }
}
