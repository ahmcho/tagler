<?php

namespace Tagler\Modules\Media\Enums;

/**
 * Fixed values of the security headers. `X-Content-Type-Options` and `Content-Security-Policy` each use one value,
 * so they share this enum instead of one enum each.
 */
enum HttpHeaderValueEnum: string
{
    case NoSniff = 'nosniff';
    case SandboxCsp = "default-src 'none'; sandbox";
    case NoIndexNoFollow = 'noindex, nofollow';
}
