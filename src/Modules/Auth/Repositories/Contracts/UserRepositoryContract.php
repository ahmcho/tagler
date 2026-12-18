<?php

namespace Tagler\Modules\Auth\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Media\Models\Media;

interface UserRepositoryContract extends EloquentRepositoryContract
{
    /**
     * Number of users that hold the given role.
     */
    public function countWithRole(string $roleName): int;

    /**
     * The user with the given email, or null when none exists.
     */
    public function findByEmail(string $email): ?User;

    /**
     * One page of users whose name contains the term, with only `id` and `name`, sorted by name.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function search(string $term): LengthAwarePaginator;

    /**
     * Attaches the avatar to the user, or detaches the current one when null.
     */
    public function syncAvatar(User $user, ?Media $avatar): void;
}
