<?php

namespace Tagler\Modules\Blog\Exceptions;

use RuntimeException;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;

/**
 * A known reason that stops an import. It never holds the database message.
 */
class BlogImportException extends RuntimeException
{
    public function __construct(public readonly BlogImportErrorEnum $error)
    {
        parent::__construct($error->value);
    }
}
