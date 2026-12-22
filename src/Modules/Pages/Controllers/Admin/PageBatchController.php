<?php

namespace Tagler\Modules\Pages\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Tagler\Crud\Requests\BatchRequest;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Requests\PageBatchStatusRequest;
use Tagler\Modules\Pages\Services\Contracts\PageServiceContract;

/**
 * Actions on the checked pages of the list. A batch has no route-bound page, so each action maps to a class-level
 * policy method.
 */
class PageBatchController extends Controller
{
    public function __construct(
        private readonly PageServiceContract $service,
    ) {
        $this->authorizeResource(Page::class, 'page');
    }

    public function status(PageBatchStatusRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        $count = $this->service->updateStatusMany(
            ids: $payload['ids'],
            status: PageStatusEnum::from($payload['status']),
            publishDate: $payload['publish_date'] ?? null,
            publishTime: $payload['publish_time'] ?? null,
        );

        return back()->with('status', __('pages.messages.batch_updated', ['count' => $count]));
    }

    public function delete(BatchRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        $count = $this->service->deleteMany($payload['ids']);

        return redirect()->route('pages.index')->with('status', __('pages.messages.batch_deleted', ['count' => $count]));
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return [
            'status' => 'publishAny',
            'delete' => 'deleteAny',
        ];
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return ['status', 'delete'];
    }
}
