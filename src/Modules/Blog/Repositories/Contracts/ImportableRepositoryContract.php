<?php

namespace Tagler\Modules\Blog\Repositories\Contracts;

/**
 * Bulk writes of the blog import. See `HasImportWrites`.
 */
interface ImportableRepositoryContract
{
    /**
     * Deletes every record and what belongs to it.
     */
    public function deleteAll(): int;

    /**
     * @param  array<string, mixed>  $attributes  column values
     * @param  array<string, array<string, string>>  $translations  locale => field => value
     * @return int the new id
     */
    public function insertImported(array $attributes, array $translations): int;
}
