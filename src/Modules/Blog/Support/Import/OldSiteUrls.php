<?php

namespace Tagler\Modules\Blog\Support\Import;

/**
 * Addresses of the old site. The user gives the address where the site answers now. The content can use another one,
 * for example the live domain, so both count as the old site.
 */
final readonly class OldSiteUrls
{
    public function __construct(
        private string $siteUrl,
        private ?string $homeUrl = null,
    ) {}

    /**
     * An address from the content as an absolute one. Null when it is not a web address, for example `data:`.
     */
    public function absolute(string $url): ?string
    {
        $url = trim($url);

        return match (true) {
            $url === '' => null,
            preg_match('#^https?://#i', $url) === 1 => $url,
            str_starts_with($url, '//') => parse_url($this->siteUrl, PHP_URL_SCHEME).':'.$url,
            preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) === 1 => null,
            str_starts_with($url, '/') => $this->origin($this->siteUrl).$url,
            default => $this->siteUrl.'/'.$url,
        };
    }

    /**
     * The address to download an image from. Null when the image is not on the old site.
     */
    public function downloadUrl(string $url): ?string
    {
        foreach (array_filter([$this->siteUrl, $this->homeUrl]) as $base) {
            if ($this->hostOf($url) !== $this->hostOf($base)) {
                continue;
            }

            $basePath = rtrim((string) parse_url($base, PHP_URL_PATH), '/');
            $path = (string) parse_url($url, PHP_URL_PATH);

            // The site can be in a folder on one address and at the root on the other.
            if ($base !== $this->siteUrl && ($basePath === '' || str_starts_with($path, $basePath.'/'))) {
                $path = rtrim((string) parse_url($this->siteUrl, PHP_URL_PATH), '/').substr($path, strlen($basePath));
            }

            $query = parse_url($url, PHP_URL_QUERY);

            return $this->origin($this->siteUrl).$this->encodePath($path).(is_string($query) ? '?'.$query : '');
        }

        return null;
    }

    public function isOnSite(string $url): bool
    {
        return $this->hostOf($url) === $this->hostOf($this->siteUrl);
    }

    /**
     * Host and port in lowercase, without `www.`.
     */
    private function hostOf(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host)) {
            return null;
        }

        $port = parse_url($url, PHP_URL_PORT);

        return preg_replace('/^www\./', '', strtolower($host)).(is_int($port) && ! in_array($port, [80, 443], true) ? ':'.$port : '');
    }

    private function origin(string $url): string
    {
        preg_match('#^https?://[^/?\#]+#i', $url, $match);

        return $match[0] ?? '';
    }

    /**
     * File names can have spaces and letters of any language.
     */
    private function encodePath(string $path): string
    {
        return implode('/', array_map(fn (string $part): string => rawurlencode(rawurldecode($part)), explode('/', $path)));
    }
}
