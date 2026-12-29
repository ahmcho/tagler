<?php

namespace Tagler\Modules\Notifications\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Services\Contracts\SubscriberServiceContract;
use Tagler\Modules\Notifications\Support\SubscriptionLink;
use Tagler\Modules\Notifications\Support\SubscriptionPage;

/**
 * The links in the emails. The signature of the address is the authorization, so a visitor needs no account.
 */
class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriberServiceContract $service,
        private readonly SubscriptionPage $page,
    ) {}

    public function showConfirm(Request $request, int $subscriber): Response
    {
        return $this->confirmable($request, $subscriber) === null
            ? $this->invalid($request)
            : $this->page->respond($request, 'confirm', withButton: true);
    }

    public function confirm(Request $request, int $subscriber): Response
    {
        $model = $this->confirmable($request, $subscriber);

        if ($model === null) {
            return $this->invalid($request);
        }

        $this->service->confirm($model, $request->has('browser') ? $request->integer('browser') : null);

        return $this->page->respond($request, 'confirmed');
    }

    public function showUnsubscribe(Request $request, int $subscriber): Response
    {
        return $this->signed($request, $subscriber) === null
            ? $this->invalid($request)
            : $this->page->respond($request, 'unsubscribe', withButton: true);
    }

    /**
     * Mail programs also post here, for the "Unsubscribe" button that they show next to the sender.
     */
    public function unsubscribe(Request $request, int $subscriber): Response
    {
        $model = $this->signed($request, $subscriber);

        if ($model === null) {
            return $this->invalid($request);
        }

        $this->service->unsubscribe($model);

        return $this->page->respond($request, 'unsubscribed');
    }

    /**
     * The subscriber of a valid link, in the language of that subscriber. Null when the link was changed or is too
     * old, or when the subscriber was deleted.
     */
    private function signed(Request $request, int $subscriberId): ?Subscriber
    {
        $subscriber = $request->hasValidRelativeSignature() ? $this->service->find($subscriberId) : null;

        if ($subscriber !== null) {
            app()->setLocale($subscriber->locale);
        }

        return $subscriber;
    }

    private function confirmable(Request $request, int $subscriberId): ?Subscriber
    {
        $subscriber = $this->signed($request, $subscriberId);

        return $subscriber !== null && hash_equals(SubscriptionLink::emailHash($subscriber), (string) $request->query('hash'))
            ? $subscriber
            : null;
    }

    private function invalid(Request $request): Response
    {
        return $this->page->respond($request, 'invalid', status: Response::HTTP_FORBIDDEN);
    }
}
