<?php

namespace App\Modules\Blog\Observers;

use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Support\PublicPostCache;

/**
 * A post change can also change the series box of the other parts, so a post in a series clears every post.
 */
class PostObserver
{
    public function __construct(private readonly PublicPostCache $cache) {}

    public function saved(Post $post): void
    {
        $this->forget($post);
    }

    public function deleted(Post $post): void
    {
        $this->forget($post);
    }

    private function forget(Post $post): void
    {
        if ($post->series_id !== null || $post->getOriginal('series_id') !== null) {
            $this->cache->flushAll();

            return;
        }

        $this->cache->forgetPost($post->id);
    }
}
