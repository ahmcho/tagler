<?php

namespace Tagler\Modules\Dashboard\Services\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Dashboard\Enums\DashboardPeriodEnum;

/**
 * Dashboard numbers. Each method leaves out the data that the user has no permission to list.
 */
interface DashboardServiceContract
{
    /**
     * @return array<string, int> `users`, `posts` and `pages`
     */
    public function counts(User $user): array;

    /**
     * New records for each day or month, including the empty ones.
     *
     * @return list<array<string, int|string>> `date`, then `users`, `posts` and `pages`
     */
    public function timeline(User $user, DashboardPeriodEnum $period): array;

    /**
     * @return array<string, array<string, int>> `posts` and `pages`, each as status => count
     */
    public function statuses(User $user): array;

    /**
     * @return Collection<int, Post>|null
     */
    public function topPosts(User $user): ?Collection;

    /**
     * @return array{files: int, bytes: int, categories: array<string, array{files: int, bytes: int}>, quota_bytes: int|null}|null
     */
    public function mediaUsage(User $user): ?array;

    /**
     * Activity log entries for each day or month, including the empty ones.
     *
     * @return list<array{date: string, entries: int}>|null
     */
    public function activity(User $user, DashboardPeriodEnum $period): ?array;
}
