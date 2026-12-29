<?php

namespace Tagler\Modules\Notifications\Support;

use App\Enums\ModuleEnum;

/**
 * The public form that the Twig function `subscribe_form()` prints. Empty while the module is off, and on the pages
 * that the email links open.
 */
final class SubscribeForm
{
    public static function render(string $locale): string
    {
        if (modules(ModuleEnum::Notifications)->isDisabled() || request()->routeIs('subscriptions.*')) {
            return '';
        }

        return view('notifications.subscribe-form', [
            'locale' => $locale,
            'vapidKey' => config('webpush.vapid.private_key') ? config('webpush.vapid.public_key') : null,
            'script' => self::scriptUrl(),
        ])->render();
    }

    /**
     * `public/modules/notifications` is a link to the `public` folder of this module.
     */
    public static function scriptUrl(): string
    {
        return '/modules/notifications/subscribe.js?v='.filemtime(__DIR__.'/../public/subscribe.js');
    }
}
