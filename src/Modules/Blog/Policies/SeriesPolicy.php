<?php

namespace Tagler\Modules\Blog\Policies;

use App\Concerns\HasModuleCheck;
use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Blog\Models\Series;

class SeriesPolicy
{
    use HasModuleCheck, HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('series.index'));
    }

    public function create(User $user): Response
    {
        return $this->check(allowed: $user->can('series.store'));
    }

    public function update(User $user, Series $series): Response
    {
        return $this->check(allowed: $user->can('series.update'));
    }

    public function delete(User $user, Series $series): Response
    {
        return $this->check(allowed: $user->can('series.destroy'));
    }

    protected function module(): ModuleEnum
    {
        return ModuleEnum::Blog;
    }
}
