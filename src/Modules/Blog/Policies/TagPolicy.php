<?php

namespace Tagler\Modules\Blog\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Blog\Models\Tag;

class TagPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('tags.index'));
    }

    public function create(User $user): Response
    {
        return $this->check(allowed: $user->can('tags.store'));
    }

    public function update(User $user, Tag $tag): Response
    {
        return $this->check(allowed: $user->can('tags.update'));
    }

    public function delete(User $user, Tag $tag): Response
    {
        return $this->check(allowed: $user->can('tags.destroy'));
    }
}
