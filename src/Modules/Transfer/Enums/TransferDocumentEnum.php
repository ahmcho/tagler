<?php

namespace Tagler\Modules\Transfer\Enums;

/**
 * The JSON files of the zip that are not a copy of one table.
 */
enum TransferDocumentEnum: string
{
    case Manifest = 'manifest';

    /** The id and email of each user that a record names. Users themselves are not exported. */
    case Users = 'users';

    /** The roles with the names of their permissions, without the Admin role. */
    case Roles = 'roles';
}
