<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;
use Tests\Support\PageFixtures;

test('a scheduled page whose publish time has passed becomes published', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));

    $page = PageFixtures::create(['status' => PageStatusEnum::Scheduled, 'publish_date' => '2026-11-23', 'publish_time' => '11:00']);

    $this->artisan('tagler:pages:publish-scheduled')->assertSuccessful();

    expect($page->fresh()->status)->toBe(PageStatusEnum::Published);
});

test('a scheduled page becomes published at exactly its publish time', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));

    $page = PageFixtures::create(['status' => PageStatusEnum::Scheduled, 'publish_date' => '2026-11-23', 'publish_time' => '12:00']);

    $this->artisan('tagler:pages:publish-scheduled')->assertSuccessful();

    expect($page->fresh()->status)->toBe(PageStatusEnum::Published);
});

test('a scheduled page with a future publish time stays scheduled', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));

    $page = PageFixtures::create(['status' => PageStatusEnum::Scheduled, 'publish_date' => '2026-11-23', 'publish_time' => '13:00']);

    $this->artisan('tagler:pages:publish-scheduled')->assertSuccessful();

    expect($page->fresh()->status)->toBe(PageStatusEnum::Scheduled);
});

test('a draft with a past publish time stays a draft', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));

    $page = PageFixtures::create(['status' => PageStatusEnum::Draft, 'publish_date' => '2026-11-23', 'publish_time' => '11:00']);

    $this->artisan('tagler:pages:publish-scheduled')->assertSuccessful();

    expect($page->fresh()->status)->toBe(PageStatusEnum::Draft);
});

test('a scheduled page with no publish time is published and gets one', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));

    $page = PageFixtures::create(['status' => PageStatusEnum::Scheduled, 'publish_date' => null, 'publish_time' => null]);

    $this->artisan('tagler:pages:publish-scheduled')->assertSuccessful();

    $page->refresh();

    expect($page->status)->toBe(PageStatusEnum::Published)
        ->and($page->publish_date)->not->toBeNull()
        ->and($page->publish_time)->not->toBeNull();
});

test('the command reports how many pages it published', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));

    PageFixtures::create(['status' => PageStatusEnum::Scheduled, 'publish_date' => '2026-11-23', 'publish_time' => '11:00']);
    PageFixtures::create(['status' => PageStatusEnum::Scheduled, 'publish_date' => '2026-11-23', 'publish_time' => '11:30']);
    PageFixtures::create(['status' => PageStatusEnum::Scheduled, 'publish_date' => '2026-11-23', 'publish_time' => '13:00']);

    $this->artisan('tagler:pages:publish-scheduled')
        ->expectsOutputToContain('Published 2 scheduled page(s).')
        ->assertSuccessful();

    expect(Page::query()->where('status', PageStatusEnum::Scheduled)->count())->toBe(1);
});

test('the publish command runs every minute without overlapping', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains((string) $event->command, 'tagler:pages:publish-scheduled'));

    expect($events)->toHaveCount(1);

    $event = $events->first();

    expect($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
