<?php

namespace App\Modules\Blog\Policies;

use App\Models\User;
use App\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use App\Modules\Blog\Models\Series;
use Illuminate\Auth\Access\Response;

class SeriesPolicy
{
    use HasTranslatedDenialResponse;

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
}
