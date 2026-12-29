<?php

use App\Models\User;
use Carbon\CarbonImmutable;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\WebPush;
use NotificationChannels\WebPush\WebPushChannel;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Notifications\Enums\DeliveryStatusEnum;
use Tagler\Modules\Notifications\Enums\NotificationAudienceEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Models\NotificationDelivery;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Notifications\DeliverMessage;
use Tagler\Modules\Notifications\Notifications\TestMessage;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    modules('notifications')->enable();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function messageForm(array $overrides = []): array
{
    return [
        'title' => 'News', 'body' => '<p>Hello</p>', 'body_format' => 'html', 'push_text' => '', 'url' => '', 'image' => null,
        'channels' => ['email'], 'audience' => 'all', 'subscriber_ids' => [], ...$overrides,
    ];
}

/**
 * Runs the command of the scheduler, then all jobs. With the `database` queue, a failed job does not stop the command.
 */
function deliverNow(): void
{
    config(['queue.default' => 'database']);
    test()->artisan('tagler:notifications:send')->assertSuccessful();
    test()->artisan('queue:work', ['--queue' => 'default,notifications', '--stop-when-empty' => true, '--sleep' => 0])->assertSuccessful();
}

/**
 * @param  array<string, array{success: bool, status: int}>  $answers  Endpoint => the answer of the push service
 */
function fakePushService(array $answers): void
{
    $webPush = Mockery::mock(WebPush::class);
    $webPush->shouldReceive('queueNotification');
    $webPush->shouldReceive('flush')->andReturnUsing(function () use ($answers): Generator {
        foreach ($answers as $endpoint => $answer) {
            yield new MessageSentReport(new PsrRequest('POST', $endpoint), new PsrResponse($answer['status']), $answer['success'], "Status {$answer['status']}");
        }
    });
    app()->when(WebPushChannel::class)->needs(WebPush::class)->give(fn () => $webPush);
}

test('a message needs the text of each channel that it uses', function (): void {
    $this->post(route('notifications.store'), messageForm(['body' => '', 'channels' => ['email', 'push'], 'audience' => 'selected']))
        ->assertSessionHasErrors(['body', 'push_text', 'subscriber_ids']);
    $this->post(route('notifications.store'), messageForm(['channels' => [], 'url' => 'javascript:alert(1)']))
        ->assertSessionHasErrors(['channels', 'url']);

    $this->post(route('notifications.store'), messageForm(['body' => '<p>Hello</p><script>alert(1)</script>']))
        ->assertRedirect(route('notifications.show', NotificationMessage::query()->sole()));

    $message = NotificationMessage::query()->sole();
    expect($message->status)->toBe(NotificationStatusEnum::Draft)
        ->and($message->body)->not->toContain('script')
        ->and($message->created_by)->toBe($this->admin->id);
});

test('a send reaches only confirmed and subscribed addresses, once', function (): void {
    $reached = Subscriber::factory()->create(['locale' => 'ru']);
    Subscriber::factory()->unconfirmed()->create();
    Subscriber::factory()->unsubscribed()->create();
    Subscriber::factory()->anonymous()->create();
    $message = NotificationMessage::factory()->create(['title' => 'News', 'body' => '<p>Hi <a href="/en/about">about</a></p>', 'url' => 'https://example.com/more']);

    $this->post(route('notifications.send', $message))->assertRedirect(route('notifications.show', $message));
    expect($message->refresh()->status)->toBe(NotificationStatusEnum::Sending);

    deliverNow();
    deliverNow();

    $sent = Mail::mailer()->getSymfonyTransport()->messages();
    expect($sent)->toHaveCount(1);
    $email = $sent[0]->getOriginalMessage();

    expect($email->getTo()[0]->getAddress())->toBe($reached->email)
        ->and($email->getSubject())->toBe('News')
        ->and($email->getHtmlBody())->toContain('href="'.config('app.url').'/en/about"', __('notifications.email.unsubscribe', locale: 'ru'))
        ->and($email->getTextBody())->toContain('https://example.com/more')->not->toContain('<p>')
        ->and($email->getHeaders()->get('List-Unsubscribe')->getBodyAsString())->toContain("/subscriptions/{$reached->id}/unsubscribe")
        ->and($email->getHeaders()->get('List-Unsubscribe-Post')->getBodyAsString())->toBe('List-Unsubscribe=One-Click')
        ->and($message->refresh()->status)->toBe(NotificationStatusEnum::Sent)
        ->and($message->deliveries()->sole()->status)->toBe(DeliveryStatusEnum::Sent);

    $this->post(route('notifications.send', $message))->assertRedirect();
    expect($message->refresh()->status)->toBe(NotificationStatusEnum::Sent);
});

test('a selected audience gets the message and nobody else', function (): void {
    $chosen = Subscriber::factory()->create();
    Subscriber::factory()->create();

    $this->get(route('notifications.create', ['subscribers' => "{$chosen->id},x"]))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('notifications/create')
        ->where('model.audience', NotificationAudienceEnum::Selected->value)
        ->where('model.subscribers', [['id' => $chosen->id, 'label' => $chosen->email]]));

    $this->post(route('notifications.store'), messageForm(['audience' => 'selected', 'subscriber_ids' => [$chosen->id]]))->assertRedirect();
    $this->post(route('notifications.send', NotificationMessage::query()->sole()));

    expect(NotificationDelivery::query()->sole()->subscriber_id)->toBe($chosen->id);
});

test('a send without a recipient stays a draft', function (): void {
    $message = NotificationMessage::factory()->create();

    $this->post(route('notifications.send', $message))->assertInertiaFlash('toast.message', __('notifications.errors.no_recipients'));

    expect($message->refresh()->status)->toBe(NotificationStatusEnum::Draft);
});

test('the email limits hold back the rest of a large send', function (): void {
    Notification::fake();
    config(['modules.notifications.limits.email' => ['per_minute' => 2, 'per_day' => 3]]);
    Subscriber::factory()->count(5)->create();
    $message = NotificationMessage::factory()->create();
    $this->post(route('notifications.send', $message));
    $queued = fn (): int => $message->deliveries()->where('status', DeliveryStatusEnum::Queued)->count();

    $this->artisan('tagler:notifications:send');
    expect($queued())->toBe(2);

    // Nothing left the queue, so nothing more goes in.
    $this->artisan('tagler:notifications:send');
    expect($queued())->toBe(2);

    // The queue is empty again, but the day has room for only one more.
    $message->deliveries()->where('status', DeliveryStatusEnum::Queued)->update(['status' => DeliveryStatusEnum::Sent]);
    $this->artisan('tagler:notifications:send');
    expect($queued())->toBe(1);

    $message->deliveries()->where('status', DeliveryStatusEnum::Queued)->update(['status' => DeliveryStatusEnum::Sent]);
    $this->artisan('tagler:notifications:send');
    expect($queued())->toBe(0);

    $this->travel(25)->hours();
    $this->artisan('tagler:notifications:send');
    expect($queued())->toBe(2);
});

test('a failure is kept without the address after three tries, and can be sent again', function (): void {
    $subscriber = Subscriber::factory()->create();
    $message = NotificationMessage::factory()->create();
    $tries = 0;
    $broken = true;
    Event::listen(MessageSending::class, function () use (&$tries, &$broken, $subscriber): void {
        $tries++;
        throw_if($broken, RuntimeException::class, "550 Mailbox {$subscriber->email} refused");
    });

    $this->post(route('notifications.send', $message));
    deliverNow();
    expect($message->refresh()->status)->toBe(NotificationStatusEnum::Sending);

    $this->travel(61)->seconds();
    deliverNow();
    $this->travel(301)->seconds();
    deliverNow();
    deliverNow();

    $delivery = $message->deliveries()->sole();
    expect($tries)->toBe(3)
        ->and($delivery->status)->toBe(DeliveryStatusEnum::Failed)
        ->and($delivery->error)->toBe('550 Mailbox *** refused')
        ->and($message->refresh()->status)->toBe(NotificationStatusEnum::Sent);

    $broken = false;
    $this->post(route('notifications.retry', $message))->assertRedirect();
    deliverNow();
    expect($delivery->refresh()->status)->toBe(DeliveryStatusEnum::Sent)->and($delivery->error)->toBeNull();
});

test('a job that waits in the queue sends nothing after a cancel or an unsubscribe', function (): void {
    [$first, $second] = Subscriber::factory()->count(2)->create();
    $message = NotificationMessage::factory()->create();
    $this->post(route('notifications.send', $message));
    config(['queue.default' => 'database']);
    $this->artisan('tagler:notifications:send');

    $first->update(['unsubscribed_at' => now()]);
    $this->artisan('queue:work', ['--queue' => 'notifications', '--once' => true]);
    $this->post(route('notifications.cancel', $message))->assertRedirect();
    $this->artisan('queue:work', ['--queue' => 'notifications', '--stop-when-empty' => true, '--sleep' => 0]);

    expect(Mail::mailer()->getSymfonyTransport()->messages())->toHaveCount(0)
        ->and($message->deliveries()->pluck('status')->unique()->all())->toBe([DeliveryStatusEnum::Cancelled])
        ->and($message->refresh()->status)->toBe(NotificationStatusEnum::Cancelled);
});

test('a deleted subscriber does not keep a send open', function (): void {
    $subscriber = Subscriber::factory()->create();
    $message = NotificationMessage::factory()->create();
    $this->post(route('notifications.send', $message));
    $this->delete(route('subscribers.destroy', $subscriber))->assertRedirect();

    deliverNow();

    expect($message->refresh()->status)->toBe(NotificationStatusEnum::Sent)
        ->and($message->deliveries()->sole()->status)->toBe(DeliveryStatusEnum::Cancelled);
});

test('a schedule uses the timezone of the settings and starts on time', function (): void {
    Notification::fake();
    setting()->setMany(['timezone' => 'America/New_York']);
    $this->travelTo(CarbonImmutable::parse('2027-01-10 08:00:00', 'UTC'));
    Subscriber::factory()->create();
    $message = NotificationMessage::factory()->create();

    $this->post(route('notifications.schedule', $message), ['publish_date' => '2027-01-10', 'publish_time' => '02:59'])->assertSessionHasErrors('publish_time');
    $this->post(route('notifications.schedule', $message), ['publish_date' => '2027-01-10', 'publish_time' => '04:00'])->assertSessionHasNoErrors();
    expect($message->refresh()->scheduled_at->equalTo(CarbonImmutable::parse('2027-01-10 09:00:00', 'UTC')))->toBeTrue();

    $this->artisan('tagler:notifications:send');
    Notification::assertNothingSent();

    $this->travelTo(CarbonImmutable::parse('2027-01-10 09:00:30', 'UTC'));
    $this->artisan('tagler:notifications:send');
    Notification::assertCount(1);
});

test('a module that is off stops the sends and returns late messages to draft', function (): void {
    Subscriber::factory()->create();
    $sending = NotificationMessage::factory()->create();
    $this->post(route('notifications.send', $sending));
    $late = NotificationMessage::factory()->scheduled(now()->subMinute())->create();
    $later = NotificationMessage::factory()->scheduled(now()->addDay())->create();
    modules('notifications')->disable();

    deliverNow();

    expect($sending->refresh()->status)->toBe(NotificationStatusEnum::Cancelled)
        ->and($late->refresh()->status)->toBe(NotificationStatusEnum::Draft)
        ->and($later->refresh()->status)->toBe(NotificationStatusEnum::Scheduled)
        ->and(Mail::mailer()->getSymfonyTransport()->messages())->toHaveCount(0);
});

test('a browser message is sent when one browser accepts it, and expired browsers are removed', function (): void {
    $subscriber = Subscriber::factory()->withBrowser('https://fcm.googleapis.com/a')->withBrowser('https://fcm.googleapis.com/b')->create();
    fakePushService([
        'https://fcm.googleapis.com/a' => ['success' => false, 'status' => 410],
        'https://fcm.googleapis.com/b' => ['success' => true, 'status' => 201],
    ]);
    $message = NotificationMessage::factory()->onChannels(NotificationChannelEnum::Push)->create();
    $this->post(route('notifications.send', $message));

    deliverNow();

    expect($message->deliveries()->sole()->status)->toBe(DeliveryStatusEnum::Sent)
        ->and($subscriber->pushSubscriptions()->pluck('endpoint')->all())->toBe(['https://fcm.googleapis.com/b']);
});

test('a browser message fails at once when every browser is gone, and tries again after other errors', function (int $status, DeliveryStatusEnum $expected): void {
    Subscriber::factory()->withBrowser('https://fcm.googleapis.com/a')->create();
    fakePushService(['https://fcm.googleapis.com/a' => ['success' => false, 'status' => $status]]);
    $message = NotificationMessage::factory()->onChannels(NotificationChannelEnum::Push)->create();
    $this->post(route('notifications.send', $message));

    deliverNow();

    expect($message->deliveries()->sole()->status)->toBe($expected);
})->with([
    'gone' => [410, DeliveryStatusEnum::Failed],
    'server error' => [500, DeliveryStatusEnum::Queued],
]);

test('the text is locked after the send starts, and a copy starts as a draft', function (): void {
    Subscriber::factory()->create();
    $message = NotificationMessage::factory()->create(['title' => 'First']);
    $this->post(route('notifications.send', $message));

    $this->put(route('notifications.update', $message), messageForm(['title' => 'Second']))->assertForbidden();
    $this->delete(route('notifications.destroy', $message))->assertForbidden();
    expect($message->refresh()->title)->toBe('First');

    $this->post(route('notifications.duplicate', $message))->assertRedirect();
    $copy = NotificationMessage::query()->latest('id')->first();
    expect($copy->title)->toBe('First')->and($copy->status)->toBe(NotificationStatusEnum::Draft)->and($copy->started_at)->toBeNull();
});

test('a test email goes only to the admin', function (): void {
    Notification::fake();
    Subscriber::factory()->create();
    $message = NotificationMessage::factory()->create();

    $this->post(route('notifications.test', $message))->assertRedirect();

    Notification::assertSentTo($this->admin, TestMessage::class);
    Notification::assertNotSentTo(Subscriber::all(), DeliverMessage::class);
    expect(NotificationDelivery::query()->count())->toBe(0);
});

test('the pages show the message, its recipients and its email', function (): void {
    Subscriber::factory()->count(2)->create();
    Subscriber::factory()->anonymous()->create();
    $message = NotificationMessage::factory()->onChannels(NotificationChannelEnum::Email, NotificationChannelEnum::Push)->create();

    $this->get(route('notifications.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('notifications/index')->where('notifications.data.0.can.send', true));
    $this->get(route('notifications.show', $message))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('notifications/show')->where('recipients', ['email' => 2, 'push' => 1])->has('deliveries.data', 0));
    $this->get(route('notifications.edit', $message))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('notifications/edit')->where('model.channels', ['email', 'push']));
    $this->get(route('notifications.preview', $message))->assertOk()->assertSee($message->title);
    $this->getJson(route('notifications.subscribers-search', ['q' => 'browser']))->assertOk()->assertJsonStructure(['data', 'has_more']);
});

test('writing a message does not permit sending it', function (): void {
    $writer = User::factory()->create();
    $writer->givePermissionTo(['notifications.index', 'notifications.store', 'notifications.update']);
    Subscriber::factory()->create();
    $draft = NotificationMessage::factory()->create();
    $scheduled = NotificationMessage::factory()->scheduled(now()->addDay())->create();
    $this->actingAs($writer);

    $this->put(route('notifications.update', $draft), messageForm())->assertRedirect();
    $this->put(route('notifications.update', $scheduled), messageForm())->assertForbidden();

    foreach (['send', 'schedule', 'unschedule', 'cancel', 'retry', 'test'] as $action) {
        $this->post(route("notifications.{$action}", $draft))->assertForbidden();
    }
});
