<?php

namespace Tagler\Modules\Theme\Enums;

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
     * The permission that edits and deletes sources of this type.
     */
    public function permission(): string
    {
        return match ($this) {
            self::Layout => 'themes.layouts',
            self::Partial => 'themes.partials',
            self::Template => 'themes.templates',
            self::Content => 'themes.content',
            self::Asset => 'themes.assets',
        };
    }

    /**
     * The lucide icon drawn before this type's tab. `NamedIcon` must know the name.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Layout => 'layout-template',
            self::Partial => 'puzzle',
            self::Template => 'file-code',
            self::Content => 'file-text',
            self::Asset => 'brush',
        };
    }

    /**
     * Layouts, partials and templates are Twig. Content blocks are HTML; assets are CSS or JS.
     */
    public function isTwig(): bool
    {
        return in_array($this, [self::Layout, self::Partial, self::Template], true);
    }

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
