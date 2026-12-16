<?php

namespace App\Modules\Theme\Enums;

/**
 * The kinds of theme source. Only a content block has a locale.
 */
enum ThemeSourceTypeEnum: string
{
    case Layout = 'layout';
    case Partial = 'partial';
    case Template = 'template';
    case Content = 'content';
    case Asset = 'asset';

    /**
     * The package folder that holds sources of this type.
     */
    public function folder(): string
    {
        return match ($this) {
            self::Layout => 'layouts',
            self::Partial => 'partials',
            self::Template => 'templates',
            self::Content => 'content',
            self::Asset => 'assets',
        };
    }
}
