<?php

namespace Tagler\Modules\Theme\Enums;

/**
 * The file types a theme asset may have, keyed by file extension.
 */
enum ThemeContentTypeEnum: string
{
    case Css = 'css';
    case Js = 'js';

    /**
     * The `Content-Type` header value of the asset.
     */
    public function contentType(): string
    {
        return match ($this) {
            self::Css => 'text/css; charset=UTF-8',
            self::Js => 'text/javascript; charset=UTF-8',
        };
    }
}
