<?php

namespace Tagler\Modules\Notifications\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * The address where our server sends the browser messages. It comes from a visitor, so it must be an address of a
 * known push service. If not, a visitor could make the server call an internal address.
 */
class PushEndpointRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = is_string($value) ? parse_url($value) : false;
        $isKnown = is_array($url)
            && ($url['scheme'] ?? null) === 'https'
            && array_diff_key($url, array_flip(['scheme', 'host', 'path', 'query'])) === []
            && Str::is(config('modules.notifications.push_hosts'), Str::lower($url['host'] ?? ''));

        if (! $isKnown) {
            $fail(__('notifications.errors.push_service'));
        }
    }
}
