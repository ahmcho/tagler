<?php

namespace Tagler\Modules\Blog\Support\Import;

use Dom\HTMLDocument;
use Illuminate\Support\Str;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;

/**
 * Finds the social media posts that the HTML of an old site shows in iframes. Other iframes, for example maps, have no
 * place in the CMS.
 */
final class SocialEmbeds
{
    /**
     * The iframe addresses of each network, and the public address of the post. The player of a YouTube playlist or live
     * channel has a word of 11 letters in the place of the video id. TikTok finds a video by its id only, but its
     * addresses need a user name, and the player does not have it.
     */
    private const array POST_URLS = [
        '~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/(?!videoseries|live_stream)([\w-]{11})(?:[/?#].*)?$~i' => 'https://www.youtube.com/watch?v=$1',
        '~^https?://player\.vimeo\.com/video/(\d+)\?(?:[^#]*&)?h=([0-9a-f]+).*$~i' => 'https://vimeo.com/$1/$2',
        '~^https?://player\.vimeo\.com/video/(\d+).*$~i' => 'https://vimeo.com/$1',
        '~^https?://(?:www\.)?instagram\.com/((?:[\w.]+/)?(?:p|reel|tv)/[\w-]+)/embed.*$~i' => 'https://www.instagram.com/$1/',
        '~^https?://(?:www\.)?tiktok\.com/(?:embed(?:/v\d+)?|player/v\d+)/(\d+).*$~i' => 'https://www.tiktok.com/@_/video/$1',
        '~^https?://platform\.(?:twitter|x)\.com/embed/Tweet\.html\?(?:[^#]*&)?id=(\d+).*$~i' => 'https://x.com/i/web/status/$1',
        '~^https?://(?:www\.)?linkedin\.com/embed/(feed/update/urn(?::|%3A)li(?::|%3A)\w+(?::|%3A)\d+).*$~i' => 'https://www.linkedin.com/$1',
        '~^https?://(?:t|telegram)\.me/(\w+/\d+)\?.*$~i' => 'https://t.me/$1',
        '~^https?://(?:www\.)?threads\.(?:com|net)/(@[\w.]+/post/[\w-]+)/embed.*$~i' => 'https://www.threads.com/$1',
        '~^https?://assets\.pinterest\.com/ext/embed\.html\?(?:[^#]*&)?id=(\d+).*$~i' => 'https://www.pinterest.com/pin/$1/',
    ];

    /**
     * The posts in the order of the bodies, each one once. They follow the rules of the post form, so an editor can
     * save the imported post again.
     *
     * @param  array<array-key, string>  $bodies  HTML that is not sanitized, because the sanitizer removes the iframes
     * @return list<array{network: string, url: string}>
     */
    public static function find(array $bodies): array
    {
        $socialPosts = [];

        foreach ($bodies as $html) {
            foreach (self::iframeUrls($html) as $iframeUrl) {
                $url = self::postUrl($iframeUrl);

                if ($url === null || strlen($url) > 2048 || ! Str::isUrl($url, ['http', 'https'])) {
                    continue;
                }

                foreach (SocialNetworkEnum::cases() as $network) {
                    $embedUrl = $network->embedUrl($url);

                    if ($embedUrl !== null) {
                        $socialPosts[$embedUrl] ??= ['network' => $network->value, 'url' => $url];
                    }
                }
            }
        }

        return array_slice(array_values($socialPosts), 0, (int) config('modules.blog.social_posts_max'));
    }

    /**
     * @return list<string>
     */
    private static function iframeUrls(string $html): array
    {
        if (stripos($html, '<iframe') === false) {
            return [];
        }

        $urls = [];

        foreach (HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8')->querySelectorAll('iframe') as $iframe) {
            // Plugins that load an iframe late keep its address in a data attribute.
            foreach (['src', 'data-src', 'data-lazy-src'] as $attribute) {
                $urls[] = (string) preg_replace('~^//~', 'https://', trim((string) $iframe->getAttribute($attribute)));
            }
        }

        return array_values(array_filter($urls, filled(...)));
    }

    /**
     * The public address of the post in an iframe, or null when the iframe does not show one post.
     */
    private static function postUrl(string $iframeUrl): ?string
    {
        // The plugins of Facebook get the address of the post in their query.
        if (preg_match('~^https?://(?:www\.)?facebook\.com/(?:v[\d.]+/)?plugins/(?:post|video)\.php\?~i', $iframeUrl) === 1) {
            parse_str((string) parse_url($iframeUrl, PHP_URL_QUERY), $query);

            return is_string($query['href'] ?? null) ? $query['href'] : null;
        }

        foreach (self::POST_URLS as $pattern => $postUrl) {
            if (preg_match($pattern, $iframeUrl) === 1) {
                return (string) preg_replace($pattern, $postUrl, $iframeUrl);
            }
        }

        return null;
    }
}
