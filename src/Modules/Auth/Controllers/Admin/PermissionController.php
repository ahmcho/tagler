<?php

namespace Tagler\Modules\Auth\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Auth\Concerns\RendersPaginatedRecords;
use Tagler\Modules\Auth\Concerns\RendersSearchResults;
use Tagler\Modules\Auth\Models\Permission;
use Tagler\Modules\Auth\Requests\PermissionIndexRequest;
use Tagler\Modules\Auth\Resources\PermissionResource;
use Tagler\Modules\Auth\Resources\PermissionSearchResource;
use Tagler\Modules\Auth\Services\Contracts\PermissionServiceContract;

class PermissionController extends Controller
{
    use RendersPaginatedRecords, RendersSearchResults;

    public function __construct(private readonly PermissionServiceContract $service)
    {
        $this->authorizeResource(Permission::class, 'permission');
    }

    public function show(Permission $permission): Response
    {
        return Inertia::render('permissions/show', [
            'permission' => PermissionResource::make($permission->load('roles'))->resolve(),
        ]);
    }

    /**
     * Async search for the permission filter on the roles index.
     */
    public function search(Request $request): JsonResponse
    {
        $permissions = $this->service->search(term: (string) $request->query('q', ''));

        return $this->searchResponse(paginator: $permissions, resource: PermissionSearchResource::class);
    }

    public function index(PermissionIndexRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['id', 'name', 'description', 'guard_name', 'created_at'],
        );

        return Inertia::render('permissions/index', [
            'permissions' => $this->paginatedRecords($paginator, PermissionResource::class),
            'filters' => (object) $request->filters(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), ['search' => 'viewAny']);
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return array_merge(parent::resourceMethodsWithoutModels(), ['search']);
    }
}
