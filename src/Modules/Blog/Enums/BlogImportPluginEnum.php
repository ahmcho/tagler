<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * The translation plugins of old sites that an import can read.
 */
enum BlogImportPluginEnum: string
{
    case None = 'none';
    case RainLabTranslate = 'rainlab_translate';
    case Polylang = 'polylang';
    case Wpml = 'wpml';
    case TranslatePress = 'translatepress';
    case QTranslate = 'qtranslate';
}
