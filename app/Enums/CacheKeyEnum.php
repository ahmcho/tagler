<?php

namespace App\Enums;

/**
 * Every cache key and key prefix the application writes. A prefix case is followed by the dynamic part, for
 * example `blog.public.{version}.{post}.{locale}`. Changing a value orphans the entries stored under the old key.
 */
enum CacheKeyEnum: string
{
    case SettingsAll = 'settings:all';
    case ModulesAll = 'modules:all';
    case SetupLock = 'setup:lock';
    case ThemeRegistry = 'theme.registry.v4';
    case TranslationsVersion = 'translations:version';
    case TranslationsLoaded = 'translations:loaded';
    case BlogPublicVersion = 'blog.public.version';
    case BlogPublic = 'blog.public';
    case BlogImportRun = 'blog.import.run';
    case BlogImportCancelled = 'blog.import.cancelled';
    case PagesPublicVersion = 'pages.public.version';
    case PagesPublic = 'pages.public';
}
