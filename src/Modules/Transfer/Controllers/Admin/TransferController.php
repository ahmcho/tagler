<?php

namespace Tagler\Modules\Transfer\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Media\Enums\CacheControlEnum;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Media\Enums\HttpHeaderValueEnum;
use Tagler\Modules\Media\Services\ChunkedUploadService;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use Tagler\Modules\Transfer\Requests\TransferImportRequest;
use Tagler\Modules\Transfer\Requests\TransferInspectRequest;
use Tagler\Modules\Transfer\Requests\TransferUploadRequest;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;
use Tagler\Modules\Transfer\Support\TransferRun;

/**
 * The "Import/Export" page. Every action answers with JSON, because the page stays open while a run works. Errors are
 * codes of `TransferErrorEnum`, which the page translates.
 */
class TransferController extends Controller
{
    /** The folder of the chunked uploads. */
    private const string UPLOAD_SCOPE = 'transfer';

    public function __construct(
        private readonly TransferServiceContract $service,
        private readonly ChunkedUploadService $uploads,
    ) {
        $this->authorizeResource(TransferRun::class, 'run');
    }

    public function index(): Response
    {
        return Inertia::render('settings/import-export', [
            'run' => $this->service->state(),
            'latestExport' => $this->latestExport(),
            'maxUploadBytes' => config('modules.transfer.max_upload_megabytes') * 1024 * 1024,
        ]);
    }

    public function state(): JsonResponse
    {
        return response()->json(['run' => $this->service->state(), 'error' => null]);
    }

    public function export(): JsonResponse
    {
        return $this->start(TransferKindEnum::Export);
    }

    public function download(): BinaryFileResponse
    {
        $path = $this->service->latestExport();

        abort_if($path === null, HttpResponse::HTTP_NOT_FOUND);

        return response()->download($path, headers: [
            HttpHeaderEnum::CacheControl->value => CacheControlEnum::PrivateNoStore->value,
            HttpHeaderEnum::XContentTypeOptions->value => HttpHeaderValueEnum::NoSniff->value,
        ]);
    }

    public function upload(TransferUploadRequest $request): JsonResponse
    {
        $payload = $request->validated();

        return response()->json(['received' => $this->uploads->append(
            scope: self::UPLOAD_SCOPE,
            userId: (int) auth()->id(),
            uploadId: $payload['upload_id'],
            offset: (int) $payload['offset'],
            chunk: $payload['chunk'],
        )]);
    }

    /**
     * Shows what an uploaded zip holds. A zip that this server cannot import is deleted.
     */
    public function inspect(TransferInspectRequest $request): JsonResponse
    {
        $payload = $request->validated();
        /** @var User $user */
        $user = auth()->user();

        try {
            $manifest = $this->service->inspect($this->uploadPath($payload['upload_id']), $user);

            return response()->json([
                'manifest' => [...$manifest, 'created_at' => LocalDateFormatter::dateTime(now()->parse($manifest['created_at']))],
                'error' => null,
            ]);
        } catch (TransferException $exception) {
            $this->uploads->delete(self::UPLOAD_SCOPE, (int) auth()->id(), $payload['upload_id']);

            return response()->json(['manifest' => null, 'error' => $exception->error]);
        }
    }

    public function import(TransferImportRequest $request): JsonResponse
    {
        $payload = $request->validated();

        return $this->start(TransferKindEnum::Import, $this->uploadPath($payload['upload_id']));
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return [
            'index' => 'viewAny',
            'state' => 'viewAny',
            'export' => 'export',
            'download' => 'export',
            'upload' => 'import',
            'inspect' => 'import',
            'import' => 'import',
        ];
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return array_keys($this->resourceAbilityMap());
    }

    private function start(TransferKindEnum $kind, ?string $path = null): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $run = $this->service->start($kind, $user, $path);

        return response()->json(
            ['run' => $run, 'error' => $run === null ? TransferErrorEnum::Busy : null],
            $run === null ? HttpResponse::HTTP_CONFLICT : HttpResponse::HTTP_ACCEPTED,
        );
    }

    private function uploadPath(string $uploadId): string
    {
        return $this->uploads->path(self::UPLOAD_SCOPE, (int) auth()->id(), $uploadId);
    }

    /**
     * @return array{name: string, size: int, created_at: string}|null
     */
    private function latestExport(): ?array
    {
        $path = $this->service->latestExport();

        return $path === null ? null : [
            'name' => basename($path),
            'size' => (int) filesize($path),
            'created_at' => LocalDateFormatter::dateTime(now()->setTimestamp((int) filemtime($path))),
        ];
    }
}
