<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Services\Contracts\PageServiceContract;
use Tagler\Modules\Pages\Support\PublicPageCache;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

describe('access', function (): void {
    test('guests are redirected to the login page', function (string $route): void {
        $this->post(route($route))->assertRedirect(route('login'));
    })->with(['pages.batch.status', 'pages.batch.delete']);

    test('each action needs its own permission', function (string $route, string $needed, string $other): void {
        $payload = ['ids' => [Page::factory()->create()->id], 'status' => 'draft'];
        $allowed = User::factory()->create()->givePermissionTo($needed);
        $denied = User::factory()->create()->givePermissionTo(['pages.index', 'pages.update', $other]);

        $this->actingAs($denied)->post(route($route), $payload)->assertForbidden();
        $this->actingAs($allowed)->post(route($route), $payload)->assertRedirect()->assertSessionHasNoErrors();
    })->with([
        'status' => ['pages.batch.status', 'pages.publish', 'pages.destroy'],
        'delete' => ['pages.batch.delete', 'pages.destroy', 'pages.publish'],
    ]);
});

describe('status', function (): void {
    test('draft changes only the status of the checked pages', function (): void {
        $pages = Page::factory()->count(2)->create(['publish_date' => '2026-01-05', 'publish_time' => '10:30']);
        $unchecked = Page::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('pages.index', ['page' => 2]))
            ->post(route('pages.batch.status'), ['ids' => $pages->modelKeys(), 'status' => 'draft'])
            ->assertRedirect(route('pages.index', ['page' => 2]))
            ->assertSessionHas('status', __('pages.messages.batch_updated', ['count' => 2]));

        foreach ($pages as $page) {
            expect($page->refresh()->status)->toBe(PageStatusEnum::Draft)
                ->and($page->publish_date->toDateString())->toBe('2026-01-05')
                ->and($page->publish_time)->toBe('10:30');
        }

        expect($unchecked->refresh()->status)->toBe(PageStatusEnum::Published);
    });

    test('published gives the current moment to pages without a date and keeps the other dates', function (): void {
        $this->travelTo('2026-06-01 12:15:00');
        $undated = Page::factory()->draft()->create();
        $dated = Page::factory()->draft()->create(['publish_date' => '2026-01-05', 'publish_time' => '10:30']);

        $this->actingAs($this->admin)
            ->post(route('pages.batch.status'), ['ids' => [$undated->id, $dated->id], 'status' => 'published'])
            ->assertSessionHasNoErrors();

        expect($undated->refresh()->status)->toBe(PageStatusEnum::Published)
            ->and($undated->publish_date->toDateString())->toBe('2026-06-01')
            ->and($undated->publish_time)->toBe('12:15')
            ->and($dated->refresh()->status)->toBe(PageStatusEnum::Published)
            ->and($dated->publish_date->toDateString())->toBe('2026-01-05');
    });

    test('scheduled gives every page the same future date and time', function (): void {
        $this->travelTo('2026-06-01 12:15:00');
        $undated = Page::factory()->draft()->create();
        $dated = Page::factory()->create(['publish_date' => '2026-01-05', 'publish_time' => '10:30']);

        $this->actingAs($this->admin)
            ->post(route('pages.batch.status'), [
                'ids' => [$undated->id, $dated->id],
                'status' => 'scheduled',
                'publish_date' => '2026-06-02',
                'publish_time' => '09:00',
            ])
            ->assertSessionHasNoErrors();

        foreach ([$undated, $dated] as $page) {
            expect($page->refresh()->status)->toBe(PageStatusEnum::Scheduled)
                ->and($page->publish_date->toDateString())->toBe('2026-06-02')
                ->and($page->publish_time)->toBe('09:00');
        }
    });

    test('invalid input is refused and changes nothing', function (array $input, string $errorKey): void {
        $this->travelTo('2026-06-01 12:15:00');
        $page = Page::factory()->draft()->create();

        $this->actingAs($this->admin)
            ->post(route('pages.batch.status'), ['ids' => [$page->id], ...$input])
            ->assertSessionHasErrors($errorKey);

        expect($page->refresh()->status)->toBe(PageStatusEnum::Draft);
    })->with([
        'no pages' => [['ids' => [], 'status' => 'published'], 'ids'],
        'unknown status' => [['status' => 'archived'], 'status'],
        'schedule without a date' => [['status' => 'scheduled'], 'publish_date'],
        'schedule in the past' => [['status' => 'scheduled', 'publish_date' => '2026-06-01', 'publish_time' => '12:00'], 'publish_time'],
    ]);

    test('the public cache is cleared', function (): void {
        $page = Page::factory()->create();
        $cache = app(PublicPageCache::class);
        $cache->remember($page->id, 'en', fn (): array => ['fresh' => false]);

        app(PageServiceContract::class)->updateStatusMany([$page->id], PageStatusEnum::Draft);

        expect($cache->remember($page->id, 'en', fn (): array => ['fresh' => true]))->toBe(['fresh' => true]);
    });

    test('the activity log gets the same entry as a single change', function (): void {
        $this->actingAs($this->admin);
        [$single, $batch] = Page::factory()->draft()->count(2)->create()->all();
        $unchanged = Page::factory()->create();
        $entries = fn (Page $page) => ActivityLog::query()->where('subject_type', 'page')->where('subject_id', $page->id)->where('event', 'updated')->get();
        $this->freezeTime();

        app(PageServiceContract::class)->publish($single->fresh());
        app(PageServiceContract::class)->updateStatusMany([$batch->id, $unchanged->id], PageStatusEnum::Published);

        expect($entries($batch))->toHaveCount(1)
            ->and($entries($batch)->first()->properties->all())->toEqual($entries($single)->first()->properties->all())
            ->and($entries($batch)->first()->causer_id)->toBe($this->admin->id)
            ->and($entries($unchanged))->toBeEmpty();
    });
});

describe('delete', function (): void {
    test('the checked pages go with their translations and meta, and a missing page does not block them', function (): void {
        $pages = Page::factory()->count(2)->withTranslation('en')->create();
        $kept = Page::factory()->withTranslation('en')->create();

        foreach ([...$pages, $kept] as $page) {
            SeoMeta::factory()->for($page, 'metable')->create(['locale' => 'en']);
        }

        $this->actingAs($this->admin)
            ->post(route('pages.batch.delete'), ['ids' => [...$pages->modelKeys(), $kept->id + 1000]])
            ->assertRedirect(route('pages.index'))
            ->assertSessionHas('status', __('pages.messages.batch_deleted', ['count' => 2]));

        $this->get(route('pages.index'))
            ->assertInertia(fn (Assert $page) => $page->where('status', __('pages.messages.batch_deleted', ['count' => 2])));

        expect(Page::query()->pluck('id')->all())->toBe([$kept->id])
            ->and(DB::table('model_translations')->where('translatable_type', 'page')->distinct()->pluck('translatable_id')->all())->toBe([$kept->id])
            ->and(DB::table('seo_meta')->where('metable_type', 'page')->pluck('metable_id')->all())->toBe([$kept->id]);
    });

    test('a page with a child outside the batch refuses the whole batch', function (): void {
        $parent = Page::factory()->withTranslation('en')->create();
        $child = Page::factory()->create(['parent_id' => $parent->id]);
        $grandchild = Page::factory()->create(['parent_id' => $child->id]);
        $other = Page::factory()->create();

        foreach ([[$parent->id, $other->id], [$parent->id, $child->id, $other->id]] as $ids) {
            $this->actingAs($this->admin)
                ->post(route('pages.batch.delete'), ['ids' => $ids])
                ->assertSessionHasErrors(['delete' => __('pages.errors.has_children')]);
        }

        expect(Page::query()->count())->toBe(4)
            ->and($grandchild->refresh()->parent_id)->toBe($child->id)
            ->and($parent->translations()->exists())->toBeTrue();
    });

    test('a parent goes together with all pages below it', function (): void {
        $parent = Page::factory()->create();
        $child = Page::factory()->create(['parent_id' => $parent->id]);
        $grandchild = Page::factory()->create(['parent_id' => $child->id]);

        expect(app(PageServiceContract::class)->deleteMany([$parent->id, $child->id, $grandchild->id]))->toBe(3)
            ->and(Page::query()->exists())->toBeFalse();
    });

    test('the activity log gets an entry for each deleted page and none for a refused batch', function (): void {
        [$single, $batch, $parent] = Page::factory()->count(3)->create(['publish_date' => '2026-01-05', 'publish_time' => '10:30'])->all();
        Page::factory()->create(['parent_id' => $parent->id]);
        $entries = fn (Page $page) => ActivityLog::query()->where('subject_type', 'page')->where('subject_id', $page->id)->where('event', 'deleted')->get();
        $service = app(PageServiceContract::class);

        $service->delete($single->fresh());
        $service->deleteMany([$batch->id]);

        expect(fn () => $service->deleteMany([$parent->id]))->toThrow(ValidationException::class)
            ->and($entries($batch)->sole()->properties->all())->toEqual($entries($single)->sole()->properties->all())
            ->and($entries($parent))->toBeEmpty();
    });
});

test('the number of SQL queries does not grow with the number of pages', function (Closure $action): void {
    $service = app(PageServiceContract::class);
    $queryCount = function (int $pages) use ($action, $service): int {
        $ids = Page::factory()->draft()->count($pages)->create()->modelKeys();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $action($service, $ids);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    expect($queryCount(12))->toBe($queryCount(2));
})->with([
    'status' => fn (): Closure => fn (PageServiceContract $service, array $ids) => $service->updateStatusMany($ids, PageStatusEnum::Published),
    'delete' => fn (): Closure => fn (PageServiceContract $service, array $ids) => $service->deleteMany($ids),
]);
