<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class SetAdminLocale
{
    /**
     * Sets the admin interface language: the user's choice, then the session's (for guests on the login pages),
     * then the app default. The public site sets its locale from the URL, so it is left alone.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (self::isAdminRequest($request)) {
            $locale = $request->user()?->locale ?? $request->session()->get('locale');

            if (is_string($locale) && LocaleEnum::isSupported($locale)) {
                app()->setLocale($locale);
            }
        }

        return $next($request);
    }

    /**
     * The admin UI lives under /admin. The public site sets its own locale and reads no admin strings.
     */
    public static function isAdminRequest(Request $request): bool
    {
        return $request->is('admin', 'admin/*');
    }
}
