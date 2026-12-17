<?php

namespace Tagler\Modules\Blog\Observers;

use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Media\Models\Media;

/**
 * A cover image changed: its alt text, its visibility or its size, or it was trashed, restored or purged. Each post
 * that shows it clears its cached public props. The Meta module does the same for images chosen in the SEO fields.
 */
class CoverMediaObserver
{
    public function __construct(
        private readonly PostRepositoryContract $posts,
        private readonly PublicPostCache $cache,
    ) {}

    public function updated(Media $media): void
    {
        if ($media->wasChanged(['alt_text', 'visibility', 'metadata'])) {
            $this->forget($media);
        }
    }

    /**
     * A trash. A purge is handled before the row goes, because the database then removes the attachments.
     */
    public function deleted(Media $media): void
    {
        if (! $media->isForceDeleting()) {
            $this->forget($media);
        }
    }

    public function forceDeleting(Media $media): void
    {
        $this->forget($media);
    }

    public function restored(Media $media): void
    {
        $this->forget($media);
    }

    private function forget(Media $media): void
    {
        foreach ($this->posts->idsWithCover($media->id) as $postId) {
            $this->cache->forgetPost($postId);
        }
    }
}
