<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use NotificationChannels\WebPush\PushSubscription;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Notifications\Enums\SubscriberSourceEnum;
use Tagler\Modules\Notifications\Enums\SubscriberStatusEnum;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Notifications\ConfirmSubscription;
use Tagler\Modules\Notifications\Support\SubscriptionLink;
use Tagler\Modules\Theme\Database\Seeders\ThemeSeeder;

beforeEach(function (): void {
    $this->seed([RolesAndPermissionsSeeder::class, ThemeSeeder::class]);
    modules('notifications')->enable();
    Notification::fake();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

test('the list shows each status and filters by it', function (): void {
    $active = Subscriber::factory()->create();
    $browser = Subscriber::factory()->anonymous()->create();
    $unconfirmed = Subscriber::factory()->unconfirmed()->create();
    $unsubscribed = Subscriber::factory()->unsubscribed()->create();

    $this->actingAs($this->admin);

    foreach (['active' => [$browser->id, $active->id], 'unconfirmed' => [$unconfirmed->id], 'unsubscribed' => [$unsubscribed->id]] as $status => $ids) {
        $this->get(route('subscribers.index', ['status' => $status]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('subscribers/index', false)
            ->where('subscribers.data', fn ($rows): bool => $rows->pluck('id')->all() === $ids && $rows->pluck('status')->unique()->all() === [$status]));
    }

    $this->get(route('subscribers.index', ['search' => strtoupper((string) $active->email)]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('subscribers.data', 1)->where('subscribers.data.0.id', $active->id));
});

test('an address that an admin adds must be confirmed by its owner', function (): void {
    $this->actingAs($this->admin)
        ->post(route('subscribers.store'), ['email' => ' Person@Example.com ', 'name' => '', 'locale' => 'ru'])
        ->assertRedirect(route('subscribers.index'));

    $subscriber = Subscriber::query()->sole();

    expect($subscriber->email)->toBe('person@example.com')
        ->and($subscriber->source)->toBe(SubscriberSourceEnum::Admin)
        ->and($subscriber->status())->toBe(SubscriberStatusEnum::Unconfirmed);
    Notification::assertSentTo($subscriber, ConfirmSubscription::class);

    $this->post(route('subscribers.store'), ['email' => 'PERSON@example.com', 'name' => null, 'locale' => 'ru'])->assertSessionHasErrors('email');
});

test('only a new address must be confirmed again', function (): void {
    $subscriber = Subscriber::factory()->create();
    $this->actingAs($this->admin);

    $this->put(route('subscribers.update', $subscriber), ['email' => $subscriber->email, 'name' => 'New name', 'locale' => 'en'])->assertRedirect();
    expect($subscriber->refresh()->name)->toBe('New name')->and($subscriber->email_confirmed_at)->not->toBeNull();
    Notification::assertNothingSent();

    $this->put(route('subscribers.update', $subscriber), ['email' => 'new@example.com', 'name' => null, 'locale' => 'en'])->assertRedirect();
    expect($subscriber->refresh()->email_confirmed_at)->toBeNull();
    Notification::assertSentTo($subscriber, ConfirmSubscription::class);
});

test('a delete also removes the browsers', function (): void {
    $subscriber = Subscriber::factory()->withBrowser()->create();

    $this->actingAs($this->admin)->delete(route('subscribers.destroy', $subscriber))->assertRedirect();

    expect(Subscriber::query()->count())->toBe(0)->and(PushSubscription::query()->count())->toBe(0);
});

test('the pages need their permission and the module', function (): void {
    $subscriber = Subscriber::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('subscribers.index'))->assertForbidden();
    $this->delete(route('subscribers.destroy', $subscriber))->assertForbidden();

    modules('notifications')->disable();
    $this->actingAs($this->admin)->get(route('subscribers.index'))->assertForbidden();
});

test('opening the confirmation link changes nothing, and its button confirms the address', function (): void {
    $subscriber = Subscriber::factory()->unconfirmed()->create(['locale' => 'ru']);
    $url = SubscriptionLink::confirm($subscriber);

    $this->get($url)->assertOk()->assertSee(__('notifications.public.confirm.button', locale: 'ru'));
    expect($subscriber->refresh()->email_confirmed_at)->toBeNull();

    $this->post($url)->assertOk()->assertSee(__('notifications.public.confirmed.title', locale: 'ru'));
    expect($subscriber->refresh()->status())->toBe(SubscriberStatusEnum::Active);
});

test('a confirmation link that is changed, old or for another address does not work', function (): void {
    $subscriber = Subscriber::factory()->unconfirmed()->create();
    $url = SubscriptionLink::confirm($subscriber);

    $this->post($url.'0')->assertForbidden();
    $this->post(URL::temporarySignedRoute('subscriptions.confirm', now()->addDay(), ['subscriber' => $subscriber->id], absolute: false))->assertForbidden();

    $subscriber->update(['email' => 'other@example.com']);
    $this->post($url)->assertForbidden();

    $fresh = SubscriptionLink::confirm($subscriber);
    $this->travel(8)->days();
    $this->post($fresh)->assertForbidden();

    expect($subscriber->refresh()->email_confirmed_at)->toBeNull();
});

test('a confirmation adds the anonymous browser to the subscriber', function (): void {
    $anonymous = Subscriber::factory()->anonymous()->create();
    $subscriber = Subscriber::factory()->unconfirmed()->create();
    $other = Subscriber::factory()->withBrowser()->create();

    $this->post(SubscriptionLink::confirm($subscriber, $anonymous->id))->assertOk();
    expect($subscriber->pushSubscriptions()->count())->toBe(1)->and($anonymous->fresh())->toBeNull();

    // A browser that already belongs to a person stays there.
    $this->post(SubscriptionLink::confirm($subscriber, $other->id))->assertOk();
    expect($other->pushSubscriptions()->count())->toBe(1);
});

test('unsubscribe stops email and push and keeps the row, also while the module is off', function (): void {
    $subscriber = Subscriber::factory()->withBrowser()->create();
    $url = SubscriptionLink::unsubscribe($subscriber);
    modules('notifications')->disable();

    $this->get($url)->assertOk()->assertSee(__('notifications.public.unsubscribe.button'));
    expect($subscriber->refresh()->unsubscribed_at)->toBeNull();

    $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect($subscriber->refresh()->status())->toBe(SubscriberStatusEnum::Unsubscribed)
        ->and($subscriber->pushSubscriptions()->count())->toBe(0);

    $this->post(route('subscriptions.unsubscribe.store', $subscriber))->assertForbidden();
});

test('the purge removes only addresses that nobody confirmed in time', function (): void {
    $old = ['confirmation_sent_at' => now()->subDays(8)];
    $expired = Subscriber::factory()->unconfirmed()->create($old);
    $withBrowser = Subscriber::factory()->unconfirmed()->withBrowser()->create($old);
    $unsubscribed = Subscriber::factory()->unsubscribed()->create($old);
    $confirmed = Subscriber::factory()->create($old);
    $recent = Subscriber::factory()->unconfirmed()->create();

    $this->artisan('tagler:notifications:purge-subscribers')->assertSuccessful();

    expect($expired->fresh())->toBeNull()
        ->and($withBrowser->fresh()->email)->toBeNull()
        ->and($unsubscribed->fresh()->email)->not->toBeNull()
        ->and($confirmed->fresh()->email)->not->toBeNull()
        ->and($recent->fresh()->email)->not->toBeNull();
});
