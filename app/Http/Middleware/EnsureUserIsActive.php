<?php

namespace App\Http\Middleware;

use App\Modules\Auth\Enums\ModelStatusEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->status !== ModelStatusEnum::Active) {
            auth('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('translations.auth.inactive')]);
        }

        return $next($request);
    }
}
