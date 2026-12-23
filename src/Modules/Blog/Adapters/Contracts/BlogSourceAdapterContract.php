<?php

namespace Tagler\Modules\Blog\Adapters\Contracts;

use stdClass;

/**
 * Reads the tables of one old CMS. It only runs SELECT queries and returns rows. A strategy gives them a meaning.
 */
interface BlogSourceAdapterContract
{
    /**
     * Whether the database has the tables of this CMS under the given prefix.
     */
    public function isCompatible(): bool;

    /**
     * @return list<stdClass> one row for each post that is not trash or an automatic draft
     */
    public function posts(): array;

    /**
     * @return array<int, string> user id => email
     */
    public function authorEmails(): array;
}
