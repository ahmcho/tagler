<?php

namespace Tagler\Modules\Blog\Policies;

use App\Concerns\HasModuleCheck;
use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Blog\Models\Category;

class CategoryPolicy
{
    use HasModuleCheck, HasTranslatedDenialResponse;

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

    /**
     * Saving the order of the whole tree, where there is no single category to check.
     */
    public function reorder(User $user): Response
    {
        return $this->check(allowed: $user->can('categories.update'));
    }

    protected function module(): ModuleEnum
    {
        return ModuleEnum::Blog;
    }
}
