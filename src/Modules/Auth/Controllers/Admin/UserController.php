<?php

namespace Tagler\Modules\Auth\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Auth\Concerns\RendersPaginatedRecords;
use Tagler\Modules\Auth\Requests\UserRequest;
use Tagler\Modules\Auth\Resources\RoleResource;
use Tagler\Modules\Auth\Resources\RoleSearchResource;
use Tagler\Modules\Auth\Resources\UserResource;
use Tagler\Modules\Auth\Services\Contracts\RoleServiceContract;
use Tagler\Modules\Auth\Services\Contracts\UserServiceContract;

class UserController extends Controller
{
    use RendersPaginatedRecords;

    public function __construct(
        private readonly UserServiceContract $service,
        private readonly RoleServiceContract $roleService,
    ) {
        $this->authorizeResource(User::class, 'user');
    }

    public function index(UserRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['id', 'name', 'email', 'status', 'created_at'],
            relations: ['roles'],
        );

        $payload = $request->validated();

        return Inertia::render('users/index', [
            'users' => $this->paginatedRecords($paginator, UserResource::class),
            'filters' => (object) $request->filters(),
            'selectedRole' => $this->selectedRole($payload['role'] ?? null),
            'status' => session('status'),
        ]);
    }

    public function show(User $user): Response
    {
        return Inertia::render('users/show', [
            'user' => UserResource::make($user->load('roles'))->resolve(),
        ]);
    }

    public function create(): Response
    {
        $model = new User;
        $model->setRelation('roles', collect());

        return Inertia::render('users/create', [
            'model' => UserResource::make($model)->resolve(),
            'roles' => $this->roleOptions(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return Redirect::route('users.index')->with('status', __('translations.common.operation_success'));
    }

    public function edit(User $user): Response
    {
        return Inertia::render('users/edit', [
            'model' => UserResource::make($user->load('roles'))->resolve(),
            'roles' => $this->roleOptions(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->service->update($user, $request->validated());

        return Redirect::route('users.index')->with('status', __('translations.common.operation_success'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->service->delete($user);

        return Redirect::route('users.index')->with('status', __('translations.common.operation_success'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function selectedRole(?int $roleId): ?array
    {
        return $roleId === null ? null : RoleSearchResource::make($this->roleService->findById($roleId, columns: ['id', 'name']))->resolve();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function roleOptions(): array
    {
        return RoleResource::collection($this->roleService->getAll(columns: ['id', 'name']))->resolve();
    }
}
