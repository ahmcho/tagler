<?php

namespace Tagler\Modules\Blog\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Tagler\Crud\Requests\BatchRequest;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Requests\PostBatchStatusRequest;
use Tagler\Modules\Blog\Services\Contracts\PostServiceContract;

/**
 * Actions on the checked posts of the list. A batch has no route-bound post, so each action maps to a class-level
 * policy method.
 */
class PostBatchController extends Controller
{
    public function __construct(
        private readonly PostServiceContract $service,
    ) {
        $this->authorizeResource(Post::class, 'post');
    }

    public function status(PostBatchStatusRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        $count = $this->service->updateStatusMany(
            ids: $payload['ids'],
            status: PostStatusEnum::from($payload['status']),
            publishDate: $payload['publish_date'] ?? null,
            publishTime: $payload['publish_time'] ?? null,
        );

        return back()->with('status', __('blog.messages.batch_updated', ['count' => $count]));
    }

    public function delete(BatchRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        $count = $this->service->deleteMany($payload['ids']);

        return redirect()->route('posts.index')->with('status', __('blog.messages.batch_deleted', ['count' => $count]));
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
