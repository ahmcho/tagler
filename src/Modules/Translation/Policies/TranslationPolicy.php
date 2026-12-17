<?php

namespace Tagler\Modules\Translation\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;

class TranslationPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('translations.index'));
    }

    public function update(User $user): Response
    {
        return $this->check(allowed: $user->can('translations.update'));
    }
}
