<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Pages\Controllers\Public\PublicNotFoundController;

/**
 * Shows the 404 page of the theme on the public routes of a module that is off. Admin routes do not need it, because
 * the policies of the module deny them.
 */
class EnsureModuleIsEnabled
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        return modules($module)->isEnabled() ? $next($request) : PublicNotFoundController::response($request);
    }
}
