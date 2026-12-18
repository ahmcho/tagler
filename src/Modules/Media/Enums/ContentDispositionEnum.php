<?php

namespace Tagler\Modules\Media\Enums;

/**
 * Values of the `Content-Disposition` type that a file response may use.
 */
enum ContentDispositionEnum: string
{
    case Inline = 'inline';
    case Attachment = 'attachment';
}
