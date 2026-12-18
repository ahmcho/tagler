<?php

namespace Tagler\Modules\Media\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tagler\Modules\Media\Models\MediaFolder;
use Tagler\Modules\Media\Requests\MediaFolderMoveRequest;
use Tagler\Modules\Media\Requests\MediaFolderRequest;
use Tagler\Modules\Media\Resources\MediaFolderResource;
use Tagler\Modules\Media\Services\Contracts\MediaBatchServiceContract;
use Tagler\Modules\Media\Services\Contracts\MediaFolderServiceContract;

class MediaFolderController extends Controller
{
    public function __construct(
        private readonly MediaFolderServiceContract $service,
        private readonly MediaBatchServiceContract $batch,
    ) {
        $this->authorizeResource(MediaFolder::class, 'folder');
    }

    public function index(): JsonResponse
    {
        return MediaFolderResource::collection($this->service->allFolders())->response();
    }

    public function store(MediaFolderRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $payload = $request->validated();

        $folder = $this->service->create(
            $payload['name'],
            $payload['parent_id'] ?? null,
            $user,
        );

        return MediaFolderResource::make($folder)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(MediaFolderRequest $request, MediaFolder $folder): JsonResponse
    {
        $payload = $request->validated();

        $folder = $this->service->rename($folder, $payload['name']);

        return MediaFolderResource::make($folder)->response();
    }

    public function move(MediaFolderMoveRequest $request, MediaFolder $folder): JsonResponse
    {
        $payload = $request->validated();

        $folder = $this->service->move($folder, $payload['parent_id']);

        return MediaFolderResource::make($folder)->response();
    }

    /**
     * The folder and everything inside it, as a zip that streams. Trashed files are left out.
     */
    public function download(MediaFolder $folder): StreamedResponse
    {
        return $this->batch->download([], [$folder->getKey()]);
    }

    public function destroy(MediaFolder $folder): Response
    {
        $this->service->delete($folder);

        return response()->noContent();
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), [
            'move' => 'update',
            'download' => 'view',
        ]);
    }
}
