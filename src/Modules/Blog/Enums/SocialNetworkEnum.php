<?php

namespace Tagler\Modules\Blog\Enums;

use Illuminate\Support\Str;

/**
 * The social networks a blog post can link one post of.
 */
enum SocialNetworkEnum: string
{
    case YouTube = 'youtube';
    case Vimeo = 'vimeo';
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case TikTok = 'tiktok';
    case X = 'x';
    case LinkedIn = 'linkedin';
    case Telegram = 'telegram';
    case Threads = 'threads';
    case Pinterest = 'pinterest';

    /**
     * The brand name, the same in every language.
     */
    public function label(): string
    {
        return $this->name;
    }

    /**
     * The public path of the SVG icon. `public/modules/blog` is a link to the `public` folder of this module.
     */
    public function icon(): string
    {
        return "/modules/blog/icons/social/{$this->value}.svg";
    }

    /**
     * Whether the address is on a domain of this network or on a subdomain of it.
     */
    public function ownsUrl(string $url): bool
    {
        if (! in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return false;
        }

        return preg_match('/'.$this->hostPattern().'/', self::host($url)) === 1;
    }

    /**
     * The domains of the network and their subdomains, as a regex for a lowercase host name. The form uses it in
     * JavaScript to find the network of an address, so keep to the syntax that both languages know.
     */
    public function hostPattern(): string
    {
        return '(^|\.)('.$this->domains().')$';
    }

    /**
     * The iframe address of the post, or null when the address is not one post of this network. It is built from the
     * id in the address, on a fixed host, so no other part of the input reaches the iframe.
     */
    public function embedUrl(string $url): ?string
    {
        if (! $this->ownsUrl($url)) {
            return null;
        }

        $path = trim(rawurldecode((string) parse_url($url, PHP_URL_PATH)), '/');

        return match ($this) {
            self::YouTube => self::youTubeEmbed($url, $path),
            self::Vimeo => self::vimeoEmbed($path),
            self::Instagram => self::fill('https://www.instagram.com/p/%s/embed/', '~^(?:[\w.]+/)?(?:p|reel|tv)/([\w-]+)$~', $path),
            self::Facebook => self::facebookEmbed($url, $path),
            self::TikTok => self::fill('https://www.tiktok.com/embed/v2/%s', '~^@[\w.-]+/(?:video|photo)/(\d+)$~', $path),
            self::X => self::fill('https://platform.twitter.com/embed/Tweet.html?id=%s', '~^(?:\w+|i/web)/status/(\d+)(?:/(?:photo|video)/\d+)?$~', $path),
            self::LinkedIn => self::linkedInEmbed($path),
            self::Telegram => self::fill('https://t.me/%s?embed=1', '~^(?:s/)?([a-z]\w{3,}/\d+)$~i', $path),
            self::Threads => self::fill('https://www.threads.com/%s/embed', '~^(@[\w.]+/post/[\w-]+)$~', $path),
            self::Pinterest => self::fill('https://assets.pinterest.com/ext/embed.html?id=%s', '~^pin/(?:[^/]*--)?(\d+)$~', $path),
        };
    }

    /**
     * The shape of the post at this address. Only the address tells a vertical video from a normal one.
     */
    public function format(string $url): SocialPostFormatEnum
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        return match (true) {
            $this === self::TikTok,
            $this === self::YouTube && str_starts_with($path, 'shorts/'),
            $this === self::Facebook && str_starts_with($path, 'reel/'),
            $this === self::Instagram && preg_match('~^(?:[\w.]+/)?reel/~', $path) === 1 => SocialPostFormatEnum::Portrait,
            $this === self::YouTube, $this === self::Vimeo => SocialPostFormatEnum::Landscape,
            default => SocialPostFormatEnum::Card,
        };
    }

    /**
     * The domains of the network as a regex. The short-link domains are here too, so their error asks for the full
     * address and does not name a wrong network.
     */
    private function domains(): string
    {
        return match ($this) {
            self::YouTube => 'youtube\.com|youtu\.be',
            self::Vimeo => 'vimeo\.com',
            self::Instagram => 'instagram\.com',
            self::Facebook => 'facebook\.com|fb\.watch',
            self::TikTok => 'tiktok\.com',
            self::X => 'x\.com|twitter\.com',
            self::LinkedIn => 'linkedin\.com|lnkd\.in',
            self::Telegram => 't\.me|telegram\.me',
            self::Threads => 'threads\.com|threads\.net',
            self::Pinterest => 'pinterest\.(?:com|[a-z]{2}|com?\.[a-z]{2})|pin\.it',
        };
    }

    private static function youTubeEmbed(string $url, string $path): ?string
    {
        $id = match (true) {
            Str::endsWith(self::host($url), 'youtu.be') => $path,
            $path === 'watch' => self::queryValue($url, 'v'),
            default => Str::match('~^(?:shorts|live|embed)/([^/]+)$~', $path),
        };

        return self::fill('https://www.youtube-nocookie.com/embed/%s', '~^([\w-]{11})$~', $id);
    }

    /**
     * An unlisted video has a hash after its id, and the player needs it.
     */
    private static function vimeoEmbed(string $path): ?string
    {
        if (preg_match('~^(?:channels/[\w-]+/)?(\d+)(?:/([0-9a-f]+))?$~', $path, $matches) !== 1) {
            return null;
        }

        return "https://player.vimeo.com/video/{$matches[1]}".(isset($matches[2]) ? "?h={$matches[2]}" : '');
    }

    /**
     * Facebook has one plugin for videos and one for other posts. Both take the address of the post, made here from
     * its path and the ids in its query.
     */
    private static function facebookEmbed(string $url, string $path): ?string
    {
        $ids = array_filter([
            'v' => self::queryValue($url, 'v'),
            'story_fbid' => self::queryValue($url, 'story_fbid'),
            'fbid' => self::queryValue($url, 'fbid'),
            'id' => self::queryValue($url, 'id'),
        ], fn (string $id): bool => preg_match('/^\w+$/', $id) === 1);

        [$plugin, $query] = match (true) {
            preg_match('~^(?:reel/\d+|[\w.-]+/videos/(?:[^/]+/)?\d+)$~', $path) === 1 => ['video', []],
            $path === 'watch' && isset($ids['v']) => ['video', ['v' => $ids['v']]],
            preg_match('~^(?:groups/)?[\w.-]+/(?:posts|permalink)/(?:[^/]+/)?\w+$~', $path) === 1 => ['post', []],
            in_array($path, ['permalink.php', 'story.php'], true) && isset($ids['story_fbid'], $ids['id']) => ['post', ['story_fbid' => $ids['story_fbid'], 'id' => $ids['id']]],
            in_array($path, ['photo', 'photo.php'], true) && isset($ids['fbid']) => ['post', ['fbid' => $ids['fbid']]],
            default => [null, []],
        };

        if ($plugin === null) {
            return null;
        }

        $href = 'https://www.facebook.com/'.implode('/', array_map(rawurlencode(...), explode('/', $path)))
            .($query === [] ? '' : '?'.http_build_query($query));

        return "https://www.facebook.com/plugins/{$plugin}.php?".http_build_query(['href' => $href, 'show_text' => 'true']);
    }

    private static function linkedInEmbed(string $path): ?string
    {
        $isPost = preg_match('~^(?:embed/)?feed/update/urn:li:(activity|share|ugcPost):(\d+)$~', $path, $matches) === 1
            || preg_match('~^posts/.+-(activity|share|ugcPost)-(\d+)(?:-[\w-]+)?$~', $path, $matches) === 1;

        return $isPost ? "https://www.linkedin.com/embed/feed/update/urn:li:{$matches[1]}:{$matches[2]}" : null;
    }

    /**
     * The template with the first group of the pattern, or null when the subject does not match.
     */
    private static function fill(string $template, string $pattern, string $subject): ?string
    {
        return preg_match($pattern, $subject, $matches) === 1 ? sprintf($template, $matches[1]) : null;
    }

    private static function host(string $url): string
    {
        return strtolower((string) parse_url($url, PHP_URL_HOST));
    }

    private static function queryValue(string $url, string $name): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return is_string($query[$name] ?? null) ? $query[$name] : '';
    }
}
