<?php

namespace Tagler\Modules\Notifications\Support;

use Illuminate\Support\Facades\URL;
use Tagler\Modules\Notifications\Models\Subscriber;

/**
 * The signed addresses in the emails. The host comes from APP_URL, and the signature covers only the path, so a link
 * works on each host of the site.
 */
final class SubscriptionLink
{
    /**
     * The link is only for the address that got it. After a change of the address, an old link does not work.
     */
    public static function confirm(Subscriber $subscriber, ?int $anonymousId = null): string
    {
        return self::absolute(URL::temporarySignedRoute(
            'subscriptions.confirm',
            now()->addDays((int) config('modules.notifications.confirmation.expires_days')),
            array_filter([
                'subscriber' => $subscriber->id,
                'hash' => self::emailHash($subscriber),
                'browser' => $anonymousId,
            ]),
            absolute: false,
        ));
    }

    public static function unsubscribe(Subscriber $subscriber): string
    {
        return self::absolute(URL::signedRoute('subscriptions.unsubscribe', ['subscriber' => $subscriber->id], absolute: false));
    }

    public static function emailHash(Subscriber $subscriber): string
    {
        return hash('sha256', (string) $subscriber->email);
    }

    private static function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }
}
