<?php

namespace Tagler\Modules\Auth\Services\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;

interface UserServiceContract extends BaseCrudServiceContract
{
    /**
     * @param  array<string, mixed>  $payload  Validated input: name, email, password and role ids
     */
    public function create(array $payload): Model;

    /**
     * Password is optional on update: an empty value keeps the current password.
     *
     * @param  array<string, mixed>  $payload  Validated input: name, email, optional password, role ids
     */
    public function update(int|Model $modelOrModelId, array $payload): Model;

    /**
     * Sets the user's avatar to the media with the given uuid, or removes it when the uuid is null.
     */
    public function updateAvatar(User $user, ?string $mediaUuid): void;
}
