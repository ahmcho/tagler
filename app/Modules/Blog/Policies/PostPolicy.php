<?php

namespace App\Modules\Blog\Policies;

use App\Models\User;
use App\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use App\Modules\Blog\Models\Post;
use Illuminate\Auth\Access\Response;

class PostPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('blog.index'));
    }

    public function create(User $user): Response
    {
        return $this->check(allowed: $user->can('blog.store'));
    }

    public function update(User $user, Post $post): Response
    {
        return $this->check(allowed: $user->can('blog.update'));
    }

    public function delete(User $user, Post $post): Response
    {
        return $this->check(allowed: $user->can('blog.destroy'));
    }

    public function publish(User $user, Post $post): Response
    {
        return $this->check(allowed: $user->can('blog.publish'));
    }
}
