<?php

namespace Tagler\Modules\Media\Enums;

/**
 * Response header names the application sets by hand.
 */
enum HttpHeaderEnum: string
{
    case ContentType = 'Content-Type';
    case CacheControl = 'Cache-Control';
    case XContentTypeOptions = 'X-Content-Type-Options';
    case ContentSecurityPolicy = 'Content-Security-Policy';
    case XRobotsTag = 'X-Robots-Tag';
}
