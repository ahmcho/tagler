<?php

namespace Tagler\Modules\Blog\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;

interface PostRevisionRepositoryContract extends EloquentRepositoryContract
{
    /**
     * The newest revisions of a post, newest first, with the saving user loaded.
     *
     * @return Collection<int, PostRevision>
     */
    public function latestForPost(Post $post, int $limit): Collection;

    /**
     * The revision only when it belongs to the post. Other posts' revisions give null.
     */
    public function findForPost(Post $post, int $revisionId): ?PostRevision;

    /**
     * Deletes every revision of the post except the newest `$keep`.
     */
    public function pruneForPost(Post $post, int $keep): void;
}
