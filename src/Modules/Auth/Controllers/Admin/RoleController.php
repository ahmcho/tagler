<?php

namespace Tagler\Modules\Auth\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Auth\Concerns\RendersPaginatedRecords;
use Tagler\Modules\Auth\Concerns\RendersSearchResults;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Auth\Requests\RoleRequest;
use Tagler\Modules\Auth\Resources\PermissionSearchResource;
use Tagler\Modules\Auth\Resources\RoleResource;
use Tagler\Modules\Auth\Resources\RoleSearchResource;
use Tagler\Modules\Auth\Services\Contracts\PermissionServiceContract;
use Tagler\Modules\Auth\Services\Contracts\RoleServiceContract;

class RoleController extends Controller
{
    use RendersPaginatedRecords, RendersSearchResults;

    public function __construct(
        private readonly RoleServiceContract $service,
        private readonly PermissionServiceContract $permissionService,
    ) {
        $this->authorizeResource(Role::class, 'role');
    }

    public function index(RoleRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['id', 'name', 'guard_name', 'created_at'],
            relations: ['permissions'],
        );

        $payload = $request->validated();

        return Inertia::render('roles/index', [
            'roles' => $this->paginatedRecords($paginator, RoleResource::class),
            'filters' => (object) $request->filters(),
            'selectedPermission' => $this->selectedOption(
                id: $payload['permission'] ?? null,
                resolve: fn (int $id) => PermissionSearchResource::make($this->permissionService->findById($id, columns: ['id', 'name', 'description'])),
            ),
            'status' => session('status'),
        ]);
    }

    /**
     * Async search for the role pickers (roles index and user filters).
     */
    public function search(Request $request): JsonResponse
    {
        $roles = $this->service->search(term: (string) $request->query('q', ''));

        return $this->searchResponse(paginator: $roles, resource: RoleSearchResource::class);
    }

    /**
     * Async search for the permission picker on the role form. Checked against
     * the role policy, so users who manage roles can pick permissions without
     * permissions.index.
     */
    public function permissionsSearch(Request $request): JsonResponse
    {
        $permissions = $this->permissionService->search(term: (string) $request->query('q', ''));

        return $this->searchResponse(paginator: $permissions, resource: PermissionSearchResource::class);
    }

    public function create(): Response
    {
        $model = new Role;
        $model->setRelation('permissions', collect());

        return Inertia::render('roles/create', [
            'model' => RoleResource::make($model)->resolve(),
            'permissions' => $this->permissionOptions(),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return Redirect::route('roles.index')->with('status', __('translations.common.operation_success'));
    }

    public function show(Role $role): Response
    {
        return Inertia::render('roles/show', [
            'role' => RoleResource::make($role->load('permissions'))->resolve(),
        ]);
    }

    public function edit(Role $role): Response
    {
        return Inertia::render('roles/edit', [
            'model' => RoleResource::make($role->load('permissions'))->resolve(),
            'permissions' => $this->permissionOptions(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->service->update($role, $request->validated());

        return Redirect::route('roles.index')->with('status', __('translations.common.operation_success'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->service->delete($role);

        return Redirect::route('roles.index')->with('status', __('translations.common.operation_success'));
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), [
            'search' => 'viewAny',
            'permissionsSearch' => 'searchPermissions',
        ]);
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return array_merge(parent::resourceMethodsWithoutModels(), ['search', 'permissionsSearch']);
    }

    /**
     * @param  callable(int): mixed  $resolve
     * @return array<string, mixed>|null
     */
    private function selectedOption(?int $id, callable $resolve): ?array
    {
        return $id === null ? null : $resolve($id)->resolve();
    }

    /**
     * Every permission, sorted by name, for the role form's dual listbox.
     *
     * @return array<int, array{id: int, name: string, description: string|null}>
     */
    private function permissionOptions(): array
    {
        return PermissionSearchResource::collection(
            $this->permissionService->getAll(columns: ['id', 'name', 'description'])->sortBy('name')->values(),
        )->resolve();
    }
}
