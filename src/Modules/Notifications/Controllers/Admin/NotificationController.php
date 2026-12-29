<?php

namespace Tagler\Modules\Notifications\Controllers\Admin;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Auth\Concerns\RendersSearchResults;
use Tagler\Modules\Notifications\Enums\NotificationAudienceEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Exceptions\NotificationStatusException;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Requests\NotificationDeliveryRequest;
use Tagler\Modules\Notifications\Requests\NotificationMessageRequest;
use Tagler\Modules\Notifications\Requests\NotificationScheduleRequest;
use Tagler\Modules\Notifications\Resources\NotificationDeliveryResource;
use Tagler\Modules\Notifications\Resources\NotificationMessageResource;
use Tagler\Modules\Notifications\Resources\SubscriberSearchResource;
use Tagler\Modules\Notifications\Services\Contracts\NotificationMessageServiceContract;
use Tagler\Modules\Notifications\Services\Contracts\SubscriberServiceContract;
use Tagler\Modules\Notifications\Strategies\EmailStrategy;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;

class NotificationController extends Controller
{
    use RendersSearchResults;

    public function __construct(
        private readonly NotificationMessageServiceContract $service,
        private readonly SubscriberServiceContract $subscribers,
    ) {
        $this->authorizeResource(NotificationMessage::class, 'notification');
    }

    public function index(NotificationMessageRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(requestParser: $request->parser());

        return Inertia::render('notifications/index', [
            'notifications' => [
                'data' => NotificationMessageResource::collection($paginator->items())->resolve(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'filters' => (object) $request->filters(),
            'status' => session('status'),
        ]);
    }

    /**
     * `subscribers` has the ids that the admin checked in the subscriber list.
     */
    public function create(Request $request): Response
    {
        $ids = array_slice(array_filter(array_map(intval(...), explode(',', (string) $request->query('subscribers', '')))), 0, 200);

        return Inertia::render('notifications/create', [
            'model' => [
                'id' => null,
                'title' => '',
                'body' => '',
                'body_format' => BodyFormatEnum::Html,
                'push_text' => '',
                'url' => '',
                'image' => null,
                'channels' => [NotificationChannelEnum::Email],
                'audience' => $ids === [] ? NotificationAudienceEnum::All : NotificationAudienceEnum::Selected,
                'subscribers' => $this->subscriberOptions($ids),
            ],
        ]);
    }

    public function store(NotificationMessageRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $notification = $this->service->create($payload);

        return redirect()->route('notifications.show', $notification)->with('status', __('notifications.messages.created'));
    }

    public function show(NotificationDeliveryRequest $request, NotificationMessage $notification): Response
    {
        $totals = $this->service->totals($notification);
        $notification->setAttribute('failed_count', array_sum(array_column($totals, 'failed')));
        $paginator = $this->service->deliveries($notification, $request->parser());

        return Inertia::render('notifications/show', [
            'notification' => [
                ...NotificationMessageResource::make($notification)->resolve(),
                'url' => $notification->url,
                'push_text' => $notification->push_text,
                'author' => $notification->author?->name,
            ],
            'recipients' => $notification->status->isEditable() ? $this->service->recipientCounts($notification) : null,
            'totals' => (object) $totals,
            'deliveries' => [
                'data' => NotificationDeliveryResource::collection($paginator->items())->resolve(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'filters' => (object) $request->filters(),
            'status' => session('status'),
        ]);
    }

    public function edit(NotificationMessage $notification): Response
    {
        return Inertia::render('notifications/edit', [
            'model' => [
                ...$notification->only(['id', 'title', 'body', 'body_format', 'push_text', 'url', 'image', 'audience']),
                'channels' => $notification->channels->all(),
                'subscribers' => $this->subscriberOptions($notification->subscriber_ids ?? []),
            ],
        ]);
    }

    public function update(NotificationMessageRequest $request, NotificationMessage $notification): RedirectResponse
    {
        $payload = $request->validated();

        return $this->change($notification, fn () => $this->service->update($notification, $payload), 'updated');
    }

    public function destroy(NotificationMessage $notification): RedirectResponse
    {
        try {
            $this->service->delete($notification);
        } catch (NotificationStatusException $exception) {
            return $this->refuse($exception);
        }

        return redirect()->route('notifications.index')->with('status', __('notifications.messages.deleted'));
    }

    public function send(NotificationMessage $notification): RedirectResponse
    {
        return $this->change($notification, fn () => $this->service->send($notification), 'started');
    }

    public function schedule(NotificationScheduleRequest $request, NotificationMessage $notification): RedirectResponse
    {
        return $this->change($notification, fn () => $this->service->schedule($notification, $request->sendAt()), 'scheduled');
    }

    public function unschedule(NotificationMessage $notification): RedirectResponse
    {
        return $this->change($notification, fn () => $this->service->unschedule($notification), 'unscheduled');
    }

    public function cancel(NotificationMessage $notification): RedirectResponse
    {
        return $this->change($notification, fn () => $this->service->cancel($notification), 'cancelled');
    }

    public function retry(NotificationMessage $notification): RedirectResponse
    {
        return $this->change($notification, fn () => $this->service->retryFailed($notification), 'retried');
    }

    public function test(NotificationMessage $notification): RedirectResponse
    {
        return $this->change($notification, fn () => $this->service->sendTest($notification), 'test_sent');
    }

    public function duplicate(NotificationMessage $notification): RedirectResponse
    {
        $copy = $this->service->duplicate($notification);

        return redirect()->route('notifications.edit', $copy)->with('status', __('notifications.messages.duplicated'));
    }

    /**
     * The email as a subscriber gets it, without the unsubscribe link. The details page shows it in a frame.
     */
    public function preview(NotificationMessage $notification, EmailStrategy $email): HttpResponse
    {
        return response((string) $email->build($notification)->render());
    }

    public function subscribersSearch(Request $request): JsonResponse
    {
        return $this->searchResponse(
            paginator: $this->subscribers->search((string) $request->query('q', '')),
            resource: SubscriberSearchResource::class,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), [
            'send' => 'send',
            'schedule' => 'send',
            'unschedule' => 'send',
            'cancel' => 'send',
            'retry' => 'send',
            'test' => 'send',
            'preview' => 'view',
            'duplicate' => 'create',
            'subscribersSearch' => 'create',
        ]);
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return array_merge(parent::resourceMethodsWithoutModels(), ['duplicate', 'subscribersSearch']);
    }

    /**
     * @param  Closure(): mixed  $change
     * @param  string  $message  The key under `notifications.messages`
     */
    private function change(NotificationMessage $notification, Closure $change, string $message): RedirectResponse
    {
        try {
            $change();
        } catch (NotificationStatusException $exception) {
            return $this->refuse($exception);
        }

        return redirect()->route('notifications.show', $notification)->with('status', __("notifications.messages.{$message}"));
    }

    private function refuse(NotificationStatusException $exception): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

        return back();
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id: int, label: string}>
     */
    private function subscriberOptions(array $ids): array
    {
        return array_values($this->subscribers->findMany($ids)
            ->map(fn (Subscriber $subscriber): array => ['id' => $subscriber->id, 'label' => $subscriber->label()])
            ->all());
    }
}
