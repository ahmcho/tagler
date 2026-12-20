<?php

namespace Tagler\Modules\Media\Enums;

/**
 * Header names the application sets or reads by hand.
 */
enum HttpHeaderEnum: string
{
    case ContentType = 'Content-Type';
    case CacheControl = 'Cache-Control';
    case XContentTypeOptions = 'X-Content-Type-Options';
    case ContentSecurityPolicy = 'Content-Security-Policy';
    case XRobotsTag = 'X-Robots-Tag';
    /** Request header naming the `on{Event}()` handler of a page code section, see PageCodeRunner. */
    case XTaglerHandler = 'X-Tagler-Handler';
}
