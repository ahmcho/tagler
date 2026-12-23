<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * The database drivers of an old site. The values are Laravel driver names.
 */
enum BlogImportDriverEnum: string
{
    case MySql = 'mysql';
    case PostgreSql = 'pgsql';
    case Sqlite = 'sqlite';
}
