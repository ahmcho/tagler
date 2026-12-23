<?php

namespace Tagler\Modules\Blog\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Requests\BlogImportRequest;
use Tagler\Modules\Blog\Requests\BlogImportStartRequest;
use Tagler\Modules\Blog\Services\Contracts\BlogImportServiceContract;
use Tagler\Modules\Blog\Support\Import\ConnectionSettings;

/**
 * The import dialog of the post list. Every answer is JSON, because the dialog stays open while a run works. Errors
 * are codes of `BlogImportErrorEnum`, which the dialog translates.
 */
class BlogImportController extends Controller
{
    public function __construct(
        private readonly BlogImportServiceContract $service,
    ) {
        $this->authorizeResource(Post::class, 'post');
    }

    public function test(BlogImportRequest $request): JsonResponse
    {
        $payload = $request->validated();

        return response()->json(['error' => $this->service->test(ConnectionSettings::fromPayload($payload))]);
    }

    public function analyze(BlogImportRequest $request): JsonResponse
    {
        $payload = $request->validated();

        return $this->start(BlogImportKindEnum::Analysis, $payload);
    }

    public function import(BlogImportStartRequest $request): JsonResponse
    {
        $payload = $request->validated();

        return $this->start(BlogImportKindEnum::Import, $payload);
    }

    public function state(): JsonResponse
    {
        return response()->json(['run' => $this->service->state((int) auth()->id()), 'error' => null]);
    }

    public function cancel(): JsonResponse
    {
        $this->service->cancel((int) auth()->id());

        return $this->state();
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
        return ['test', 'analyze', 'import', 'state', 'cancel'];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function start(BlogImportKindEnum $kind, array $payload): JsonResponse
    {
        $run = $this->service->start($kind, ConnectionSettings::fromPayload($payload), (int) auth()->id());

        return response()->json(
            ['run' => $run, 'error' => $run === null ? BlogImportErrorEnum::Busy : null],
            $run === null ? HttpResponse::HTTP_CONFLICT : HttpResponse::HTTP_ACCEPTED,
        );
    }
}
