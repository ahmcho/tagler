<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * Why a connection, an analysis or an import stopped. The admin UI translates `posts.import.errors.{value}`, so a
 * database message never reaches the user.
 */
enum BlogImportErrorEnum: string
{
    case HostNotFound = 'host_not_found';
    case HostNotLocal = 'host_not_local';
    case FileNotFound = 'file_not_found';
    case ConnectionFailed = 'connection_failed';
    case WrongSource = 'wrong_source';
    case NoPosts = 'no_posts';
    case DumpInvalid = 'dump_invalid';
    case DumpFailed = 'dump_failed';
    case DumpTooLarge = 'dump_too_large';
    case DumpServer = 'dump_server';
    case Busy = 'busy';
    case Unexpected = 'unexpected';
}
