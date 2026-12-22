<?php

use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
});

function dashboardUser(array $permissions = []): User
{
    return User::factory()->create()->givePermissionTo($permissions);
}

/**
 * Creates one activity log entry at the given moment, after it removes the entries that the test setup wrote.
 */
function onlyActivityAt(CarbonImmutable $moment): void
{
    ActivityLog::query()->delete();
    $log = new ActivityLog(['log_name' => 'default', 'description' => 'updated']);
    $log->created_at = $moment;
    $log->save();
}

test('guests are redirected to the login page', function (): void {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('a user without permissions opens the dashboard and gets no numbers', function (): void {
    Post::factory()->create();

    $this->actingAs(dashboardUser())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('period', '30d')
            ->has('counts', 0)
            ->has('statuses', 0)
            ->missing('timeline.0.users')
            ->missing('timeline.0.posts')
            ->missing('timeline.0.pages')
            ->where('topPosts', null)
            ->where('mediaUsage', null)
            ->where('activity', null));
});

test('one permission shows only its own numbers', function (string $permission, array $counts, array $statuses, ?string $section): void {
    $sections = ['topPosts', 'mediaUsage', 'activity'];

    $this->actingAs(dashboardUser([$permission]))
        ->get(route('dashboard'))
        ->assertInertia(function (Assert $page) use ($counts, $statuses, $section, $sections): void {
            $props = $page->toArray()['props'];

            expect(array_keys($props['counts']))->toBe($counts)
                ->and(array_keys($props['timeline'][0]))->toBe(['date', ...$counts])
                ->and(array_keys($props['statuses']))->toBe($statuses)
                ->and(array_values(array_filter($sections, fn (string $key): bool => $props[$key] !== null)))->toBe($section === null ? [] : [$section]);
        });
})->with([
    'users' => ['users.index', ['users'], [], null],
    'posts' => ['blog.index', ['posts'], ['posts'], 'topPosts'],
    'pages' => ['pages.index', ['pages'], ['pages'], null],
    'media' => ['media.index', [], [], 'mediaUsage'],
    'activity log' => ['activity-logs.index', [], [], 'activity'],
]);

test('the counts, statuses and media usage cover all records', function (): void {
    Post::factory()->count(2)->create();
    Post::factory()->draft()->create();
    Page::factory()->create(['created_at' => now()->subYears(3)]);
    Media::factory()->count(2)->create(['mime_type' => 'image/png', 'size' => 500]);

    $this->actingAs(dashboardUser(['users.index', 'blog.index', 'pages.index', 'media.index']))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('counts', ['users' => User::query()->count(), 'posts' => 3, 'pages' => 1])
            ->where('statuses.posts', ['draft' => 1, 'published' => 2])
            ->where('mediaUsage.files', 2)
            ->where('mediaUsage.bytes', 1000)
            ->where('mediaUsage.categories.pictures.bytes', 1000));
});

test('each period has one point for each day or month and ignores older records', function (string $period, int $points, string $first, string $last, string $tooOld): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 09:00:00', 'UTC'));
    Post::factory()->create(['created_at' => $tooOld]);
    Post::factory()->count(2)->create();

    $this->actingAs(dashboardUser(['blog.index']))
        ->get(route('dashboard', ['period' => $period]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', $period)
            ->has('timeline', $points)
            ->where('timeline.0', ['date' => $first, 'posts' => 0])
            ->where('timeline.'.($points - 1), ['date' => $last, 'posts' => 2]));
})->with([
    '7 days' => ['7d', 7, '2026-12-16', '2026-12-22', '2026-12-15 12:00:00'],
    '30 days' => ['30d', 30, '2026-11-23', '2026-12-22', '2026-11-22 12:00:00'],
    '12 months' => ['12m', 12, '2026-01', '2026-12', '2025-12-31 12:00:00'],
]);

test('records are counted on the day of the site timezone', function (): void {
    setting()->setMany([SettingKeyEnum::Timezone->value => 'Asia/Tokyo']);
    $this->travelTo(CarbonImmutable::parse('2026-12-22 09:00:00', 'UTC'));

    // 16:00 UTC is 01:00 on the next day in Tokyo. The database stores the application timezone.
    $lateEvening = CarbonImmutable::parse('2026-12-20 16:00:00', 'UTC')->setTimezone(config('app.timezone'));
    $user = dashboardUser(['blog.index', 'activity-logs.index']);
    Post::factory()->create(['created_at' => $lateEvening]);
    onlyActivityAt($lateEvening);

    $this->actingAs($user)
        ->get(route('dashboard', ['period' => '7d']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeline.4', ['date' => '2026-12-20', 'posts' => 0])
            ->where('timeline.5', ['date' => '2026-12-21', 'posts' => 1])
            ->where('activity.4', ['date' => '2026-12-20', 'entries' => 0])
            ->where('activity.5', ['date' => '2026-12-21', 'entries' => 1]));
});

test('the activity graph counts per month for 12 months', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 09:00:00', 'UTC'));
    $user = dashboardUser(['activity-logs.index']);
    onlyActivityAt(CarbonImmutable::parse('2026-03-10 12:00:00', 'UTC'));

    $this->actingAs($user)
        ->get(route('dashboard', ['period' => '12m']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activity', 12)
            ->where('activity.2', ['date' => '2026-03', 'entries' => 1]));
});

test('the top posts are the five with the most views', function (): void {
    foreach ([3, 0, 9, 1, 7, 5, 2] as $views) {
        Post::factory()->withTranslation(values: ['title' => "Views {$views}"])->create()->forceFill(['view_count' => $views])->saveQuietly();
    }

    $this->actingAs(dashboardUser(['blog.index']))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('topPosts', fn ($posts): bool => collect($posts)->pluck('title')->all() === ['Views 9', 'Views 7', 'Views 5', 'Views 3', 'Views 2']));
});

test('an unknown period redirects to the default dashboard', function (): void {
    $this->actingAs(dashboardUser())
        ->get(route('dashboard', ['period' => '99y']))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('period');
});
