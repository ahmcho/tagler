<?php

namespace Tagler\Modules\Settings\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Finds the `/admin` routes under the path in the `backend_path` setting. `bootstrap/app.php` binds it, because the HTTP
 * kernel resolves the router before the service providers register.
 */
class BackendRouter extends Router
{
    /**
     * @param  Request  $request
     * @return Route
     */
    protected function findRoute($request)
    {
        return parent::findRoute(BackendPath::toInternal($request));
    }
}
