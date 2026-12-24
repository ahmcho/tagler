<?php

namespace Tagler\Modules\Dashboard\Services;

use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Repositories\Contracts\ActivityLogRepositoryContract;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Dashboard\Enums\DashboardPeriodEnum;
use Tagler\Modules\Dashboard\Services\Contracts\DashboardServiceContract;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Repositories\Contracts\PageRepositoryContract;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

class DashboardService implements DashboardServiceContract
{
    public function __construct(
        private readonly UserRepositoryContract $users,
        private readonly PostRepositoryContract $posts,
        private readonly PageRepositoryContract $pages,
        private readonly MediaRepositoryContract $media,
        private readonly ActivityLogRepositoryContract $activityLogs,
    ) {}

    public function counts(User $user): array
    {
        return array_map(
            fn (EloquentRepositoryContract $repository): int => $repository->count(),
            $this->visibleContent($user),
        );
    }

    public function timeline(User $user, DashboardPeriodEnum $period): array
    {
        $now = LocalDateFormatter::now();

        $series = array_map(
            fn (EloquentRepositoryContract $repository): array => $repository->countCreatedSince($period->start($now), $period->isMonthly()),
            $this->visibleContent($user),
        );

        return array_map(fn (string $bucket): array => [
            'date' => $bucket,
            ...array_map(fn (array $counts): int => $counts[$bucket] ?? 0, $series),
        ], $period->buckets($now));
    }

    public function statuses(User $user): array
    {
        $content = $this->visibleContent($user);
        unset($content['users']);

        return array_map(
            fn (EloquentRepositoryContract $repository): array => $repository->countBy('status'),
            $content,
        );
    }

    public function topPosts(User $user): ?Collection
    {
        return $this->canSeePosts($user) ? $this->posts->mostViewed(limit: 5) : null;
    }

    public function mediaUsage(User $user): ?array
    {
        if (! $user->can('viewAny', Media::class)) {
            return null;
        }

        $rows = $this->media->usageByCategory();

        return [
            'files' => (int) $rows->sum('files'),
            'bytes' => (int) $rows->sum('bytes'),
            'categories' => $rows
                ->mapWithKeys(fn (object $row): array => [$row->category => ['files' => $row->files, 'bytes' => $row->bytes]])
                ->all(),
            'quota_bytes' => config('modules.media.storage_quota_bytes'),
        ];
    }

    public function activity(User $user, DashboardPeriodEnum $period): ?array
    {
        if (! $user->can('viewAny', ActivityLog::class)) {
            return null;
        }

        $now = LocalDateFormatter::now();
        $counts = $this->activityLogs->countCreatedSince($period->start($now), $period->isMonthly());

        return array_map(
            fn (string $bucket): array => ['date' => $bucket, 'entries' => $counts[$bucket] ?? 0],
            $period->buckets($now),
        );
    }

    /**
     * The repositories of the content that the user can list.
     *
     * @return array<string, EloquentRepositoryContract>
     */
    private function visibleContent(User $user): array
    {
        return array_filter([
            'users' => $user->can('viewAny', User::class) ? $this->users : null,
            'posts' => $this->canSeePosts($user) ? $this->posts : null,
            'pages' => $user->can('viewAny', Page::class) ? $this->pages : null,
        ]);
    }

    private function canSeePosts(User $user): bool
    {
        return modules(ModuleEnum::Blog)->isEnabled() && $user->can('viewAny', Post::class);
    }
}
