<?php

namespace Tagler\Modules\Blog\Services\Contracts;

use Closure;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;

/**
 * The database server that holds the uploaded dumps. A dump has one name: its database and its read-only login.
 */
interface BlogDumpServerContract
{
    /**
     * Null when a server is set and the import accepts its address, else the reason.
     */
    public function unavailableReason(BlogImportSourceEnum $source): ?BlogImportErrorEnum;

    /**
     * Creates the database and loads the dump into it.
     *
     * @param  Closure(int): void  $progress  gets the loaded part in percent, about once a second. It can throw to stop the load.
     *
     * @throws BlogImportException
     */
    public function load(BlogImportSourceEnum $source, string $name, string $path, Closure $progress): void;

    /**
     * The table prefix of the old site. Null when its tables are not there.
     *
     * @throws BlogImportException
     */
    public function prefix(BlogImportSourceEnum $source, string $name): ?string;

    /**
     * Creates the read-only login and returns its password.
     *
     * @throws BlogImportException
     */
    public function createLogin(BlogImportSourceEnum $source, string $name): string;

    /**
     * Deletes the database and its logins. Does nothing when they do not exist.
     *
     * @throws BlogImportException
     */
    public function drop(BlogImportSourceEnum $source, string $name): void;
}
