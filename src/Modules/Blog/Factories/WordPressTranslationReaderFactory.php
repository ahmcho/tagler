<?php

namespace Tagler\Modules\Blog\Factories;

use Tagler\Modules\Blog\Adapters\Contracts\WordPressTranslationReaderContract;
use Tagler\Modules\Blog\Adapters\WordPress\PolylangReader;
use Tagler\Modules\Blog\Adapters\WordPress\QTranslateReader;
use Tagler\Modules\Blog\Adapters\WordPress\SingleLanguageReader;
use Tagler\Modules\Blog\Adapters\WordPress\TranslatePressReader;
use Tagler\Modules\Blog\Adapters\WordPress\WpmlReader;
use Tagler\Modules\Blog\Adapters\WordPressAdapter;

/**
 * Finds the translation plugin of a WordPress site. An active plugin wins over the data that a removed one left.
 */
class WordPressTranslationReaderFactory
{
    public function make(WordPressAdapter $adapter): WordPressTranslationReaderContract
    {
        $readers = [
            'polylang' => new PolylangReader($adapter),
            'sitepress' => new WpmlReader($adapter),
            'translatepress' => new TranslatePressReader($adapter),
            'qtranslate' => new QTranslateReader($adapter),
        ];

        $present = array_filter($readers, fn (WordPressTranslationReaderContract $reader): bool => $reader->isPresent());
        $plugins = implode(' ', array_filter($adapter->arrayOption('active_plugins'), is_string(...)));
        $active = array_filter($present, fn (string $name): bool => str_contains($plugins, $name), ARRAY_FILTER_USE_KEY);

        return array_first($active) ?? array_first($present) ?? new SingleLanguageReader($adapter);
    }
}
