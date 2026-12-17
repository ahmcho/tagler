<?php

namespace Tagler\Modules\Media\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse;
use Tagler\Modules\Media\Models\MediaFolder;

class MediaFolderPolicy
{
    use HasTranslatedDenialResponse;

    public function viewAny(User $user): Response
    {
        return $this->check(allowed: $user->can('media.index'));
    }

    public function view(User $user, MediaFolder $folder): Response
    {
        return $this->check(allowed: $user->can('media.index'));
    }

    public function create(User $user): Response
    {
        return $this->check(allowed: $user->can('media.folders'));
    }

    public function update(User $user, MediaFolder $folder): Response
    {
        return $this->check(allowed: $user->can('media.folders'));
    }

    public function delete(User $user, MediaFolder $folder): Response
    {
        return $this->check(allowed: $user->can('media.folders'));
    }
}
