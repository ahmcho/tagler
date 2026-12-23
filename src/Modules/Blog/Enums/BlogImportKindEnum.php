<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * What a run does. An analysis only reads the old site.
 */
enum BlogImportKindEnum: string
{
    case Analysis = 'analysis';
    case Import = 'import';
}
