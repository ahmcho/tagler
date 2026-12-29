<?php

use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\PushSubscription;
use Tagler\Modules\Notifications\Enums\SubscriberSourceEnum;
use Tagler\Modules\Notifications\Enums\SubscriberStatusEnum;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Notifications\ConfirmSubscription;
use Tagler\Modules\Notifications\Support\SubscriptionLink;
use Tagler\Modules\Theme\Database\Seeders\ThemeSeeder;

beforeEach(function (): void {
    modules('notifications')->enable();
    Notification::fake();
});

/**
 * @return array<string, mixed>
 */
function browserForm(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array
{
    return [
        'locale' => 'az',
        'endpoint' => $endpoint,
        'keys' => [
            'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
            'auth' => 'tBHItJI5svbpez7KI4CCXg',
        ],
    ];
}

test('every email address gets the same answer, and only a new one gets an email', function (): void {
    $confirmed = Subscriber::factory()->create();
    $answer = ['message' => __('notifications.form.check_email', locale: 'ru')];

    $this->postJson(route('subscriptions.store'), ['locale' => 'ru', 'email' => ' New@Example.com '])->assertOk()->assertExactJson($answer);
    $this->postJson(route('subscriptions.store'), ['locale' => 'ru', 'email' => $confirmed->email])->assertOk()->assertExactJson($answer);

    $new = Subscriber::query()->where('email', 'new@example.com')->sole();
    expect($new->source)->toBe(SubscriberSourceEnum::Form)->and($new->status())->toBe(SubscriberStatusEnum::Unconfirmed)->and($new->locale)->toBe('ru');
    Notification::assertSentTo($new, ConfirmSubscription::class);
    Notification::assertNotSentTo($confirmed, ConfirmSubscription::class);
});

test('an address gets a second confirmation only after some minutes', function (): void {
    $form = ['locale' => 'en', 'email' => 'new@example.com'];

    $this->postJson(route('subscriptions.store'), $form)->assertOk();
    $this->postJson(route('subscriptions.store'), $form)->assertOk();
    Notification::assertCount(1);

    $this->travel(11)->minutes();
    $this->postJson(route('subscriptions.store'), $form)->assertOk();
    Notification::assertCount(2);
});

test('a person who unsubscribed can come back with a new confirmation', function (): void {
    $subscriber = Subscriber::factory()->unsubscribed()->create(['confirmation_sent_at' => now()->subDay()]);

    $this->postJson(route('subscriptions.store'), ['locale' => 'en', 'email' => $subscriber->email])->assertOk();
    expect($subscriber->refresh()->status())->toBe(SubscriberStatusEnum::Unsubscribed);

    $this->seed(ThemeSeeder::class);
    $this->post(SubscriptionLink::confirm($subscriber))->assertOk();
    expect($subscriber->refresh()->status())->toBe(SubscriberStatusEnum::Active);
});

test('a browser becomes an active subscriber at once, and only one time', function (): void {
    $this->postJson(route('subscriptions.store'), browserForm())->assertOk();
    $this->postJson(route('subscriptions.store'), browserForm())->assertOk();

    $subscriber = Subscriber::query()->sole();
    expect($subscriber->status())->toBe(SubscriberStatusEnum::Active)
        ->and($subscriber->source)->toBe(SubscriberSourceEnum::Browser)
        ->and(PushSubscription::query()->count())->toBe(1);
});

test('the browser of the visitor moves to the email address only with the confirmation', function (): void {
    $this->postJson(route('subscriptions.store'), browserForm())->assertOk();
    $browser = Subscriber::query()->sole();

    $this->postJson(route('subscriptions.store'), ['locale' => 'en', 'email' => 'new@example.com', 'endpoint' => browserForm()['endpoint']])->assertOk();

    $person = Subscriber::query()->where('email', 'new@example.com')->sole();
    expect($person->hasBrowser())->toBeFalse()->and($browser->fresh()->hasBrowser())->toBeTrue();
    Notification::assertSentTo($person, ConfirmSubscription::class, fn (ConfirmSubscription $notification): bool => str_contains($notification->toMail($person)->viewData['url'], "browser={$browser->id}"));
});

test('an address that is not a known push service is refused', function (string $endpoint): void {
    $this->postJson(route('subscriptions.store'), browserForm($endpoint))->assertJsonValidationErrorFor('endpoint');

    expect(Subscriber::query()->count())->toBe(0);
})->with([
    'internal host' => 'https://tagler-cms-postgres/x',
    'loopback' => 'https://127.0.0.1/x',
    'no TLS' => 'http://fcm.googleapis.com/x',
    'other port' => 'https://fcm.googleapis.com:8080/x',
    'user part' => 'https://fcm.googleapis.com@127.0.0.1/x',
    'similar host' => 'https://fcm.googleapis.com.example.com/x',
    'similar suffix' => 'https://evilpush.apple.com/x',
]);

test('broken browser keys and an empty form are refused', function (): void {
    $this->postJson(route('subscriptions.store'), [...browserForm(), 'keys' => ['p256dh' => 'short', 'auth' => 'short']])->assertJsonValidationErrors(['keys.p256dh', 'keys.auth']);
    $this->postJson(route('subscriptions.store'), ['locale' => 'en'])->assertJsonValidationErrorFor('email');
});

test('a bot gets the usual answer and is not saved', function (): void {
    $this->postJson(route('subscriptions.store'), ['locale' => 'en', 'email' => 'bot@example.com', 'website' => 'https://spam.example'])
        ->assertOk()->assertExactJson(['message' => __('notifications.form.check_email', locale: 'en')]);

    expect(Subscriber::query()->count())->toBe(0);
});

test('one address on the internet can send the form only some times in a minute', function (): void {
    foreach (range(1, 10) as $number) {
        $this->postJson(route('subscriptions.store'), ['locale' => 'en', 'email' => "person{$number}@example.com"])->assertOk();
    }

    $this->postJson(route('subscriptions.store'), ['locale' => 'en', 'email' => 'last@example.com'])->assertTooManyRequests();
});

test('the theme shows the form only while the module is on, and the form works without JavaScript', function (): void {
    $this->seed(ThemeSeeder::class);

    // The not-found page also uses the default layout, so no page content is necessary.
    $this->get('/en/no-such-page')->assertNotFound()->assertSee('data-cms-subscribe', false)->assertSee(__('notifications.form.submit', locale: 'en'));
    $this->post(route('subscriptions.store'), ['locale' => 'en', 'email' => 'new@example.com'])
        ->assertOk()->assertSee(__('notifications.public.check_email.title', locale: 'en'))->assertDontSee('data-cms-subscribe', false);

    modules('notifications')->disable();
    $this->get('/en/no-such-page')->assertNotFound()->assertDontSee('data-cms-subscribe', false);
    $this->postJson(route('subscriptions.store'), ['locale' => 'en', 'email' => 'other@example.com'])->assertNotFound();
});
