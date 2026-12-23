<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * The old sites a blog can be imported from.
 */
enum BlogImportSourceEnum: string
{
    case October = 'october';
    case WordPress = 'wordpress';
}
