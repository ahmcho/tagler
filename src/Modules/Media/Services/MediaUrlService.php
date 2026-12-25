<?php

namespace Tagler\Modules\Media\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;

/**
 * The only place that builds media URLs. Controllers and resources call this service.
 *
 * Public files are served by uuid routes, so the storage path never appears in a URL.
 */
class MediaUrlService
{
    public function __construct(private readonly SettingServiceContract $settings) {}

    /**
     * Permanent absolute URL for public files. Null for private files.
     */
    public function publicUrl(Media $media): ?string
    {
        if ($media->visibility !== MediaVisibilityEnum::Public) {
            return null;
        }

        return route('media.public', ['file' => $media->uuid]);
    }

    /**
     * Permanent public address without a host. For images that a page of this site shows and for stored content, so
     * they work on every host and stay correct when the domain changes. Null for private files.
     */
    public function publicPath(Media $media): ?string
    {
        if ($media->visibility !== MediaVisibilityEnum::Public) {
            return null;
        }

        return route('media.public', ['file' => $media->uuid], false);
    }

    /**
     * Permanent public URL built from APP_URL instead of the request host. For values that are cached and shown to
     * every visitor, such as the Open Graph image. Null for private files.
     */
    public function appPublicUrl(Media $media): ?string
    {
        $path = $this->publicPath($media);

        return $path === null ? null : rtrim((string) config('app.url'), '/').$path;
    }

    /**
     * URL of a generated conversion (for example `thumbnail`). Public files use the public
     * uuid route. Private files use the authorized route, which the browser can load with the
     * session cookie.
     */
    public function conversionUrl(Media $media, string $conversion): ?string
    {
        if (($media->metadata['conversions'][$conversion]['path'] ?? null) === null) {
            return null;
        }

        if ($media->visibility === MediaVisibilityEnum::Public) {
            return route('media.public.conversion', ['file' => $media->uuid, 'conversion' => $conversion]);
        }

        return route('media.files.conversion', ['file' => $media->uuid, 'conversion' => $conversion]);
    }

    /**
     * A URL that expires. Public files return their permanent URL. Private files use a signed
     * uuid route whose lifetime is the file's own TTL, or the global setting when the file has none.
     * The disk's own temporary URL is never used: it would show the storage path.
     */
    public function temporaryUrl(Media $media): string
    {
        if ($media->visibility === MediaVisibilityEnum::Public) {
            return (string) $this->publicUrl($media);
        }

        return URL::temporarySignedRoute(
            'media.files.temporary',
            Carbon::now()->addMinutes($this->linkTtlMinutes($media)),
            ['file' => $media->uuid],
        );
    }

    /**
     * The file's own TTL when it has one, otherwise the global setting.
     */
    public function linkTtlMinutes(Media $media): int
    {
        return $media->link_ttl_minutes ?? $this->settings->integer(SettingKeyEnum::MediaLinkTtlMinutes, 15);
    }
}
