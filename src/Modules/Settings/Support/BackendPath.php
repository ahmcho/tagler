<?php

namespace Tagler\Modules\Settings\Support;

use Illuminate\Http\Request;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

/**
 * Translates between `/admin`, the prefix every admin route is declared with, and the first path segment that the
 * `backend_path` setting shows to the browser. The code, the route files and Wayfinder only know `/admin`.
 *
 * The setting is read on each call, never at boot: artisan runs before the settings table exists, and Octane keeps the
 * booted application between requests.
 */
class BackendPath
{
    public static function current(): string
    {
        return setting()->string(SettingKeyEnum::BackendPath) ?: 'admin';
    }

    public static function matches(Request $request): bool
    {
        return $request->segment(1) === self::current();
    }

    /**
     * `/admin/users` becomes `/{backend path}/users`. Other paths stay the same.
     */
    public static function toPublic(string $path): string
    {
        if (preg_match('#^/admin(?=[/?\#]|$)#', $path) !== 1) {
            return $path;
        }

        return '/'.self::current().substr($path, strlen('/admin'));
    }

    /**
     * The request the router matches. It is a copy, so signatures, redirects and Inertia still see the real URL. The two
     * segments change places: `/admin` then points to a path without a route, and gives the public 404 page.
     */
    public static function toInternal(Request $request): Request
    {
        $segment = $request->segment(1);

        // These paths can never be the backend path. `/up` must also work without a database.
        if ($segment === null || ($segment !== 'admin' && in_array($segment, self::reserved(), true))) {
            return $request;
        }

        $current = self::current();

        if ($current === 'admin' || ! in_array($segment, ['admin', $current], true)) {
            return $request;
        }

        $path = (string) preg_replace('#^/+[^/]+#', '/'.($segment === 'admin' ? $current : 'admin'), $request->getPathInfo());
        $query = $request->server->get('QUERY_STRING');

        $internal = $request->duplicate();
        $internal->server->set('REQUEST_URI', $request->getBaseUrl().$path.(is_string($query) && $query !== '' ? "?{$query}" : ''));

        return $internal;
    }

    /**
     * @return array<int, string>
     */
    public static function reserved(): array
    {
        return array_values(array_diff([...config('modules.pages.reserved_paths', []), ...LocaleEnum::codes()], ['admin']));
    }
}
