<?php

namespace App\Modules\Media\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Media\Requests\MediaBatchDeleteRequest;
use App\Modules\Media\Requests\MediaBatchDownloadRequest;
use App\Modules\Media\Requests\MediaBatchMoveRequest;
use App\Modules\Media\Requests\MediaBatchPurgeRequest;
use App\Modules\Media\Requests\MediaBatchRestoreRequest;
use App\Modules\Media\Services\Contracts\MediaBatchServiceContract;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Batch actions on checked files and folders. Each Request authorizes its own permissions, because
 * a batch has no single route-bound model for the resource map.
 */
class MediaBatchController extends Controller
{
    public function __construct(
        private readonly MediaBatchServiceContract $service,
    ) {}

    public function download(MediaBatchDownloadRequest $request): StreamedResponse
    {
        $payload = $request->validated();

        return $this->service->download($payload['files'] ?? [], $payload['folders'] ?? []);
    }

    public function move(MediaBatchMoveRequest $request): JsonResponse
    {
        $payload = $request->validated();

        $report = $this->service->move($payload['files'] ?? [], $payload['folders'] ?? [], $payload['folder_id'] ?? null);

        return response()->json($report->toArray());
    }

    public function trash(MediaBatchDeleteRequest $request): JsonResponse
    {
        $payload = $request->validated();

        return response()->json($this->service->trash($payload['files'] ?? [], $payload['folders'] ?? [])->toArray());
    }

    public function restore(MediaBatchRestoreRequest $request): JsonResponse
    {
        return response()->json($this->service->restore($request->validated('files'))->toArray());
    }

    public function purge(MediaBatchPurgeRequest $request): JsonResponse
    {
        return response()->json($this->service->purge($request->validated('files'))->toArray());
    }
}
