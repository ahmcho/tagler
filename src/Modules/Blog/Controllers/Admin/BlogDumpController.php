<?php

namespace Tagler\Modules\Blog\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Requests\BlogDumpLoadRequest;
use Tagler\Modules\Blog\Requests\BlogDumpUploadRequest;
use Tagler\Modules\Blog\Resources\BlogImportDumpResource;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServiceContract;

/**
 * The dumps of the import dialog. The answers are JSON, as the ones of `BlogImportController`.
 */
class BlogDumpController extends Controller
{
    public function __construct(
        private readonly BlogDumpServiceContract $service,
    ) {
        $this->authorizeResource(Post::class, 'post');
    }

    /**
     * The loaded dump of a system with its password, and the reason why dumps cannot be loaded, if any. The Telescope
     * provider does not record this action.
     */
    public function show(BlogImportSourceEnum $source): JsonResponse
    {
        $dump = $this->service->find($source);

        return response()->json([
            'dump' => $dump === null ? null : BlogImportDumpResource::make($dump)->resolve(),
            'error' => $this->service->unavailableReason($source),
            'max_bytes' => config('modules.blog.import.dump.max_megabytes') * 1024 * 1024,
        ]);
    }

    public function upload(BlogDumpUploadRequest $request): JsonResponse
    {
        $payload = $request->validated();

        return response()->json(['received' => $this->service->append(
            userId: (int) auth()->id(),
            uploadId: $payload['upload_id'],
            offset: (int) $payload['offset'],
            chunk: $payload['chunk'],
        )]);
    }

    public function load(BlogDumpLoadRequest $request): JsonResponse
    {
        $payload = $request->validated();

        try {
            $run = $this->service->start(BlogImportSourceEnum::from($payload['source']), $payload['upload_id'], $payload['file_name'], (int) auth()->id());
        } catch (BlogImportException $exception) {
            return response()->json(['run' => null, 'error' => $exception->error]);
        }

        return response()->json(
            ['run' => $run, 'error' => $run === null ? BlogImportErrorEnum::Busy : null],
            $run === null ? HttpResponse::HTTP_CONFLICT : HttpResponse::HTTP_ACCEPTED,
        );
    }

    public function drop(): JsonResponse
    {
        try {
            abort_unless($this->service->drop((int) auth()->id()), HttpResponse::HTTP_NOT_FOUND);
        } catch (BlogImportException $exception) {
            return response()->json(['error' => $exception->error]);
        }

        return response()->json(['error' => null]);
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_fill_keys($this->resourceMethodsWithoutModels(), 'import');
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return ['show', 'upload', 'load', 'drop'];
    }
}
