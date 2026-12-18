<?php

namespace Tagler\Modules\Auth\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Auth\Concerns\RendersPaginatedRecords;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Requests\ActivityLogRequest;
use Tagler\Modules\Auth\Resources\ActivityLogResource;
use Tagler\Modules\Auth\Services\Contracts\ActivityLogServiceContract;

class ActivityLogController extends Controller
{
    use RendersPaginatedRecords;

    public function __construct(private readonly ActivityLogServiceContract $service) {}

    public function index(ActivityLogRequest $request): Response
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $filters = $request->filters();

        $paginator = $this->service->getAllPaginated(filters: $filters, perPage: 20);

        return Inertia::render('activity-logs/index', [
            'records' => $this->paginatedRecords($paginator, ActivityLogResource::class),
            'filters' => (object) $filters,
        ]);
    }

    public function show(string $activityLog): Response
    {
        $log = $this->service->findOrFail($activityLog);

        Gate::authorize('view', $log);

        return Inertia::render('activity-logs/show', [
            'log' => ActivityLogResource::make($log)->resolve(),
        ]);
    }
}
