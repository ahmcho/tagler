<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * What a run does. A dump run loads an uploaded dump into the import server. An analysis only reads the old site.
 */
enum BlogImportKindEnum: string
{
    case Dump = 'dump';
    case Analysis = 'analysis';
    case Import = 'import';
}
