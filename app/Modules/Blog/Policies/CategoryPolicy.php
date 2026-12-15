<?php

namespace App\Modules\Blog\Policies;

use App\Models\User;
use App\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use App\Modules\Blog\Models\Category;
use Illuminate\Auth\Access\Response;

class CategoryPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('categories.index'));
    }

    public function create(User $user): Response
    {
        return $this->check(allowed: $user->can('categories.store'));
    }

    public function update(User $user, Category $category): Response
    {
        return $this->check(allowed: $user->can('categories.update'));
    }

    public function delete(User $user, Category $category): Response
    {
        return $this->check(allowed: $user->can('categories.destroy'));
    }
}
