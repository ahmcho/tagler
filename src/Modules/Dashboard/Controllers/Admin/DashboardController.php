<?php

namespace Tagler\Modules\Dashboard\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Dashboard\Enums\DashboardPeriodEnum;
use Tagler\Modules\Dashboard\Requests\DashboardRequest;
use Tagler\Modules\Dashboard\Resources\TopPostResource;
use Tagler\Modules\Dashboard\Services\Contracts\DashboardServiceContract;

/**
 * Every verified user can open the dashboard. The service leaves out the numbers the user has no permission to see.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly DashboardServiceContract $service) {}

    public function __invoke(DashboardRequest $request): Response
    {
        $payload = $request->validated();
        $period = DashboardPeriodEnum::tryFrom($payload['period'] ?? '') ?? DashboardPeriodEnum::ThirtyDays;

        /** @var User $user */
        $user = auth()->user();

        // Closures, so a period change queries only the props that it asks for.
        return Inertia::render('dashboard', [
            'period' => $period,
            'counts' => fn (): object => (object) $this->service->counts($user),
            'timeline' => fn (): array => $this->service->timeline($user, $period),
            'statuses' => fn (): object => (object) $this->service->statuses($user),
            'topPosts' => function () use ($user): ?array {
                $posts = $this->service->topPosts($user);

                return $posts === null ? null : TopPostResource::collection($posts)->resolve();
            },
            'mediaUsage' => fn (): ?array => $this->service->mediaUsage($user),
            'activity' => fn (): ?array => $this->service->activity($user, $period),
        ]);
    }
}
