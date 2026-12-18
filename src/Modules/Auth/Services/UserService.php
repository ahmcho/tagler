<?php

namespace Tagler\Modules\Auth\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Auth\Enums\ModelStatusEnum;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Auth\Services\Contracts\UserServiceContract;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;

class UserService extends BaseCrudService implements UserServiceContract
{
    public function __construct(UserRepositoryContract $repository, private readonly MediaRepositoryContract $mediaRepository)
    {
        parent::__construct($repository);
    }

    public function create(array $payload): Model
    {
        return DB::transaction(function () use ($payload): Model {
            $user = $this->repository->create([
                'name' => $payload['name'],
                'email' => $payload['email'],
                'password' => $payload['password'],
                'status' => $payload['status'] ?? ModelStatusEnum::Active->value,
            ]);

            $user->markEmailAsVerified();
            $user->syncRoles($payload['roles']);

            return $user;
        });
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        return DB::transaction(function () use ($modelOrModelId, $payload): Model {
            $attributes = ['name' => $payload['name'], 'email' => $payload['email']];

            if (array_key_exists('status', $payload)) {
                $attributes['status'] = $payload['status'];
            }

            if (! empty($payload['password'])) {
                $attributes['password'] = $payload['password'];
            }

            /** @var User $user */
            $user = $this->repository->update($modelOrModelId, $attributes);

            $user->syncRoles($payload['roles']);

            return $user;
        });
    }

    public function updateAvatar(User $user, ?string $mediaUuid): void
    {
        $this->repository->syncAvatar($user, $mediaUuid === null ? null : $this->mediaRepository->findByUuid($mediaUuid));
    }
}
