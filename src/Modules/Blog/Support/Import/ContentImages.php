<?php

namespace Tagler\Modules\Blog\Support\Import;

use Closure;

/**
 * Finds and changes the image addresses in sanitized HTML: every `src` of an image, and each link to an image file.
 */
final class ContentImages
{
    private const string PATTERN = '/<(img|a)\b[^>]*>/i';

    private const string IMAGE_FILE = '/\.(?:jpe?g|png|gif|webp|bmp)(?:\?.*)?$/i';

    /**
     * @param  Closure(string): ?string  $replace  gets an address and returns the new one, or null to keep it
     */
    public static function map(string $html, Closure $replace): string
    {
        return (string) preg_replace_callback(self::PATTERN, function (array $tag) use ($replace): string {
            $isImage = strtolower($tag[1]) === 'img';

            return (string) preg_replace_callback('/(\s'.($isImage ? 'src' : 'href').'=")([^"]*)"/i', function (array $match) use ($isImage, $replace): string {
                $url = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5);
                $new = $isImage || preg_match(self::IMAGE_FILE, $url) === 1 ? $replace($url) : null;

                return $new === null ? $match[0] : $match[1].e($new).'"';
            }, $tag[0]);
        }, $html);
    }

    /**
     * @return list<string>
     */
    public static function find(string $html): array
    {
        $urls = [];

        self::map($html, function (string $url) use (&$urls): null {
            $urls[] = $url;

            return null;
        });

        return $urls;
    }
}
