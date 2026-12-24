<?php

namespace App\Http\Middleware;

use App\Contracts\SetupServiceContract;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends every page to the setup screen while the application has no user, and hides that screen after that.
 */
class RedirectToSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        $isSetup = $request->routeIs('setup.*');

        if (app(SetupServiceContract::class)->isCompleted()) {
            abort_if($isSetup, Response::HTTP_NOT_FOUND);

            return $next($request);
        }

        return $isSetup || $request->routeIs('locale.update') ? $next($request) : redirect()->route('setup.show');
    }
}
