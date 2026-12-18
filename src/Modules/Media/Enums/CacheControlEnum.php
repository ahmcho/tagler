<?php

namespace Tagler\Modules\Media\Enums;

/**
 * Values of the `Cache-Control` response header.
 */
enum CacheControlEnum: string
{
    case PublicHour = 'public, max-age=3600';
    case PublicImmutableYear = 'public, max-age=31536000, immutable';
    case PrivateFiveMinutes = 'private, max-age=300';
    case PrivateNoStore = 'private, no-store';
    case NoStorePrivate = 'no-store, private';
}
