<?php

namespace Tagler\Modules\Settings\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tagler\Modules\Settings\Support\BackendPath;

/**
 * The first path segment of the admin panel. It must not hide a locale, another route, or a file in `public/`, which the
 * web server answers before the application.
 */
class BackendPathRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $value) !== 1) {
            $fail(__('translations.settings.validation.backend_path_format'));

            return;
        }

        if ($value !== 'admin' && $this->isTaken($value)) {
            $fail(__('translations.settings.validation.backend_path_taken', ['path' => $value]));
        }
    }

    private function isTaken(string $path): bool
    {
        return in_array($path, BackendPath::reserved(), true)
            || file_exists(public_path($path))
            || collect(Route::getRoutes()->getRoutes())
                ->contains(fn (RoutingRoute $route): bool => Str::before($route->uri(), '/') === $path);
    }
}
