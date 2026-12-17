<?php

namespace Tagler\Modules\Meta\Observers;

use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Contracts\SeoMetableContract;
use Tagler\Modules\Meta\Events\SeoDefaultsChanged;
use Tagler\Modules\Meta\Repositories\Contracts\SeoMetaRepositoryContract;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;

/**
 * A shared image changed: its alt text, its visibility, its size after processing, or it was trashed, restored or
 * purged. Every owner that uses
 * it clears its cache. When it is the default Open Graph image, every owner does.
 */
class MediaSeoObserver
{
    public function __construct(
        private readonly SeoMetaRepositoryContract $repository,
        private readonly SettingServiceContract $settings,
    ) {}

    public function updated(Media $media): void
    {
        if ($media->wasChanged(['alt_text', 'visibility', 'metadata'])) {
            $this->notify($media);
        }
    }

    /**
     * A trash. A purge is handled before the row goes, because the database then clears the image ids.
     */
    public function deleted(Media $media): void
    {
        if (! $media->isForceDeleting()) {
            $this->notify($media);
        }
    }

    public function forceDeleting(Media $media): void
    {
        $this->notify($media);
    }

    public function restored(Media $media): void
    {
        $this->notify($media);
    }

    private function notify(Media $media): void
    {
        foreach ($this->repository->usingMedia($media->id) as $meta) {
            if ($meta->metable instanceof SeoMetableContract) {
                $meta->metable->seoMetaChanged();
            }
        }

        if ($this->settings->string(SettingKeyEnum::DefaultOgImage) === $media->uuid) {
            SeoDefaultsChanged::dispatch();
        }
    }
}
