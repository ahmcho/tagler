<?php

namespace Tagler\Modules\Blog\Support\Import;

use finfo;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Downloads images from the old site only. The type comes from the file itself, not from the response.
 */
class ImageDownloader
{
    /** After this many connection failures in a row the old site is down, and waiting for each image takes hours. */
    private const int MAX_FAILURES = 5;

    private const int MAX_REDIRECTS = 3;

    private int $failures = 0;

    public function __construct(
        private readonly OldSiteUrls $urls,
        private readonly string $folder,
    ) {}

    /**
     * @return string|null the downloaded file, or null when the image is missing, blocked or not an allowed image
     */
    public function download(string $url): ?string
    {
        $target = $this->urls->downloadUrl($url);

        if ($target === null || $this->failures >= self::MAX_FAILURES) {
            return null;
        }

        $path = $this->folder.'/'.hash('sha256', $url);

        try {
            $response = $this->request($target);
            $isSaved = $response !== null && $this->save($response, $path);
            $this->failures = 0;
        } catch (ConnectionException) {
            $this->failures++;
            $isSaved = false;
        } catch (RuntimeException) {
            // The body broke off or was too slow.
            $isSaved = false;
        }

        if ($isSaved && $this->isAllowedImage($path)) {
            return $path;
        }

        if (is_file($path)) {
            unlink($path);
        }

        return null;
    }

    /**
     * Follows redirects by hand, because each target must also be on the old site.
     */
    private function request(string $url): ?Response
    {
        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $response = Http::withOptions(['allow_redirects' => false, 'stream' => true])
                ->connectTimeout(5)
                ->timeout((int) config('modules.blog.import.image_timeout'))
                ->get($url);

            if (! $response->redirect()) {
                return $response->successful() ? $response : null;
            }

            $next = $this->urls->absolute($response->header('Location'));

            if ($next === null || ! $this->urls->isOnSite($next)) {
                return null;
            }

            $url = $next;
        }

        return null;
    }

    private function save(Response $response, string $path): bool
    {
        $body = $response->toPsrResponse()->getBody();
        $file = fopen($path, 'wb');

        if ($file === false) {
            return false;
        }

        $maxBytes = (int) config('modules.media.max_upload_kilobytes') * 1024;
        $deadline = microtime(true) + (int) config('modules.blog.import.image_timeout');
        $bytes = 0;

        try {
            while (! $body->eof()) {
                $chunk = $body->read(65536);
                $bytes += strlen($chunk);

                if ($bytes > $maxBytes || microtime(true) > $deadline) {
                    return false;
                }

                fwrite($file, $chunk);
            }
        } finally {
            fclose($file);
        }

        return $bytes > 0;
    }

    private function isAllowedImage(string $path): bool
    {
        $type = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);

        return str_starts_with($type, 'image/') && isset(config('modules.media.allowed_mime_types')[$type]);
    }
}
