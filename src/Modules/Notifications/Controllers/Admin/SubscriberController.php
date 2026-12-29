<?php

namespace Tagler\Modules\Notifications\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Requests\SubscriberRequest;
use Tagler\Modules\Notifications\Resources\SubscriberResource;
use Tagler\Modules\Notifications\Services\Contracts\SubscriberServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Translation\Concerns\HasLocalization;

class SubscriberController extends Controller
{
    use HasLocalization;

    public function __construct(
        private readonly SubscriberServiceContract $service,
    ) {
        $this->authorizeResource(Subscriber::class, 'subscriber');
    }

    public function index(SubscriberRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['id', 'email', 'name', 'locale', 'source', 'email_confirmed_at', 'unsubscribed_at', 'created_at'],
        );

        return Inertia::render('subscribers/index', [
            'subscribers' => [
                'data' => SubscriberResource::collection($paginator->items())->resolve(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'filters' => (object) $request->filters(),
            'status' => session('status'),
            'locales' => $this->localeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('subscribers/create', [
            'model' => ['id' => null, 'email' => null, 'name' => null, 'locale' => LocaleEnum::default()],
            'locales' => $this->localeOptions(),
        ]);
    }

    public function store(SubscriberRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $this->service->create($payload);

        return redirect()->route('subscribers.index')->with('status', __('notifications.messages.subscriber_created'));
    }

    public function edit(Subscriber $subscriber): Response
    {
        $subscriber->loadCount('pushSubscriptions');

        return Inertia::render('subscribers/edit', [
            'model' => SubscriberResource::make($subscriber)->resolve(),
            'locales' => $this->localeOptions(),
        ]);
    }

    public function update(SubscriberRequest $request, Subscriber $subscriber): RedirectResponse
    {
        $payload = $request->validated();
        $this->service->update($subscriber, $payload);

        return redirect()->route('subscribers.index')->with('status', __('notifications.messages.subscriber_updated'));
    }

    public function destroy(Subscriber $subscriber): RedirectResponse
    {
        $this->service->delete($subscriber);

        return redirect()->route('subscribers.index')->with('status', __('notifications.messages.subscriber_deleted'));
    }
}
