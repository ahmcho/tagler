<?php

namespace Tagler\Modules\Blog\Policies;

use App\Concerns\HasModuleCheck;
use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Blog\Models\Post;

class PostPolicy
{
    use HasModuleCheck, HasTranslatedDenialResponse;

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

    /**
     * Previewing a linked social media post in the create or the edit form.
     */
    public function previewSocialPost(User $user): Response
    {
        return $this->check(allowed: $user->canAny(['blog.store', 'blog.update']));
    }

    /**
     * Deleting a batch of posts, where there is no single post to check.
     */
    public function deleteAny(User $user): Response
    {
        return $this->check(allowed: $user->can('blog.destroy'));
    }

    /**
     * Changing the status of a batch of posts, where there is no single post to check.
     */
    public function publishAny(User $user): Response
    {
        return $this->check(allowed: $user->can('blog.publish'));
    }

    /**
     * Replacing the whole blog with the one of an old site.
     */
    public function import(User $user): Response
    {
        return $this->check(allowed: $user->can('blog.import'));
    }

    /**
     * Reading and editing the PHP code section. The code runs on the server, so only trusted admins hold this.
     */
    public function editCode(User $user): Response
    {
        return $this->check(allowed: $user->can('blog.code'));
    }

    protected function module(): ModuleEnum
    {
        return ModuleEnum::Blog;
    }
}
