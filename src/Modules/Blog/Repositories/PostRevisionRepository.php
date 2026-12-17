<?php

namespace Tagler\Modules\Blog\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tagler\Modules\Blog\Repositories\Contracts\PostRevisionRepositoryContract;

class PostRevisionRepository extends EloquentRepository implements PostRevisionRepositoryContract
{
    public function __construct(PostRevision $model)
    {
        parent::__construct($model);
    }

    /**
     * @return Collection<int, PostRevision>
     */
    public function latestForPost(Post $post, int $limit): Collection
    {
        return $this->model->newQuery()
            ->where('post_id', $post->id)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function findForPost(Post $post, int $revisionId): ?PostRevision
    {
        return $this->model->newQuery()
            ->where('post_id', $post->id)
            ->whereKey($revisionId)
            ->first();
    }

    public function pruneForPost(Post $post, int $keep): void
    {
        $keptIds = $this->model->newQuery()
            ->where('post_id', $post->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($keep)
            ->pluck('id');

        $this->model->newQuery()
            ->where('post_id', $post->id)
            ->whereNotIn('id', $keptIds)
            ->delete();
    }
}
