<?php

namespace Tagler\Modules\Media\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Media\Enums\CacheControlEnum;
use Tagler\Modules\Media\Enums\ContentDispositionEnum;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Media\Enums\HttpHeaderValueEnum;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Requests\MediaForceRequest;
use Tagler\Modules\Media\Requests\MediaIndexRequest;
use Tagler\Modules\Media\Requests\MediaMoveRequest;
use Tagler\Modules\Media\Requests\MediaStoreRequest;
use Tagler\Modules\Media\Requests\MediaUpdateRequest;
use Tagler\Modules\Media\Requests\MediaVisibilityRequest;
use Tagler\Modules\Media\Resources\MediaResource;
use Tagler\Modules\Media\Services\Contracts\MediaServiceContract;
use Tagler\Modules\Media\Services\MediaUrlService;

class MediaController extends Controller
{
    public function __construct(
        private readonly MediaServiceContract $service,
        private readonly MediaUrlService $urls,
    ) {
        $this->authorizeResource(Media::class, 'file');
    }

    public function index(MediaIndexRequest $request): JsonResponse
    {
        $paginator = $this->service->paginateLibrary($request->filters(), $request->resultsPerPage());

        return MediaResource::collection($paginator)->response();
    }

    public function store(MediaStoreRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $payload = $request->validated();

        $media = $this->service->upload($request->file('file'), $payload, $user);

        return MediaResource::make($media->load('uploader'))->response()->setStatusCode(201);
    }

    public function show(Media $file): JsonResponse
    {
        return MediaResource::make($file->load('uploader'))->response();
    }

    public function update(MediaUpdateRequest $request, Media $file): JsonResponse
    {
        $payload = $request->validated();

        $media = $this->service->update(media: $file, payload: $payload);

        return MediaResource::make($media->load('uploader'))->response();
    }

    public function destroy(MediaForceRequest $request, Media $file): Response
    {
        $payload = $request->validated();
        $force = (bool) ($payload['force'] ?? false);

        $this->service->trash(media: $file, force: $force);

        return response()->noContent();
    }

    public function move(MediaMoveRequest $request, Media $file): JsonResponse
    {
        $payload = $request->validated();
        $folderId = $payload['folder_id'];

        $media = $this->service->move($file, $folderId);

        return MediaResource::make($media->load('uploader'))->response();
    }

    public function visibility(MediaVisibilityRequest $request, Media $file): JsonResponse
    {
        $payload = $request->validated();

        $media = $this->service->changeVisibility(
            $file,
            MediaVisibilityEnum::from($payload['visibility']),
        );

        return MediaResource::make($media->load('uploader'))->response();
    }

    public function restore(Media $file): JsonResponse
    {
        return MediaResource::make($this->service->restore($file)->load('uploader'))->response();
    }

    public function purge(MediaForceRequest $request, Media $file): Response
    {
        $payload = $request->validated();
        $force = (bool) ($payload['force'] ?? false);

        $this->service->purge(media: $file, force: $force);

        return response()->noContent();
    }

    /**
     * Streams the file with headers that stop it running as a page. Private files are only
     * served to users with the view permission; the policy check runs on this route too.
     */
    public function download(Request $request, Media $file): HttpResponse
    {
        $disposition = $request->query('disposition') === ContentDispositionEnum::Inline->value ? ContentDispositionEnum::Inline->value : ContentDispositionEnum::Attachment->value;
        $cacheControl = $file->visibility === MediaVisibilityEnum::Public ? CacheControlEnum::PublicHour->value : CacheControlEnum::PrivateNoStore->value;

        return Storage::disk($file->disk)->response($file->path, $file->original_name, [
            HttpHeaderEnum::ContentType->value => $file->mime_type,
            HttpHeaderEnum::CacheControl->value => $cacheControl,
            HttpHeaderEnum::XContentTypeOptions->value => HttpHeaderValueEnum::NoSniff->value,
            HttpHeaderEnum::ContentSecurityPolicy->value => HttpHeaderValueEnum::SandboxCsp->value,
        ], $disposition);
    }

    /**
     * Streams a generated image size. The file is never linked directly when it is private.
     */
    public function conversion(Media $file, string $conversion): HttpResponse
    {
        $data = $file->metadata['conversions'][$conversion] ?? null;

        abort_if($data === null, Response::HTTP_NOT_FOUND);

        $cacheControl = $file->visibility === MediaVisibilityEnum::Public ? CacheControlEnum::PublicHour->value : CacheControlEnum::PrivateFiveMinutes->value;

        return Storage::disk($file->disk)->response($data['path'], null, [
            HttpHeaderEnum::ContentType->value => $data['mime_type'],
            HttpHeaderEnum::CacheControl->value => $cacheControl,
            HttpHeaderEnum::XContentTypeOptions->value => HttpHeaderValueEnum::NoSniff->value,
        ], ContentDispositionEnum::Inline->value);
    }

    public function url(Media $file): JsonResponse
    {
        $isPublic = $file->visibility === MediaVisibilityEnum::Public;

        return response()->json([
            'url' => $isPublic ? $this->urls->publicUrl($file) : $this->urls->temporaryUrl($file),
            'temporary' => ! $isPublic,
        ]);
    }

    public function references(Media $file): JsonResponse
    {
        return response()->json([
            'data' => $this->service->attachments($file)->map(fn (object $row): array => [
                'type' => $row->mediable_type,
                'id' => $row->mediable_id,
                'collection' => $row->collection,
                'position' => $row->position,
            ])->values(),
        ]);
    }

    public function stats(): JsonResponse
    {
        $usage = $this->service->usage();

        return response()->json([
            'data' => [
                ...$usage,
                'quota_bytes' => config('modules.media.storage_quota_bytes'),
            ],
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), [
            'move' => 'update',
            'visibility' => 'visibility',
            'restore' => 'restore',
            'purge' => 'forceDelete',
            'download' => 'view',
            'url' => 'view',
            'references' => 'view',
            'conversion' => 'view',
        ]);
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return array_merge(parent::resourceMethodsWithoutModels(), ['stats']);
    }
}
