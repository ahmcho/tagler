<?php

namespace Tagler\Modules\Auth\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Auth\Requests\PasswordUpdateRequest;
use Tagler\Modules\Auth\Requests\TwoFactorAuthenticationRequest;

class SecurityController extends Controller
{
    public function __construct()
    {
        if (Features::canManageTwoFactorAuthentication()
            && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword')) {
            $this->middleware('password.confirm')->only('edit');
        }
    }

    /**
     * Show the user's security settings page.
     */
    public function edit(TwoFactorAuthenticationRequest $request): Response
    {
        $props = [
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
        ];

        if (Features::canManageTwoFactorAuthentication()) {
            $request->ensureStateIsValid();

            $user = auth()->user() ?? abort(HttpResponse::HTTP_UNAUTHORIZED);

            $props['twoFactorEnabled'] = $user->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return Inertia::render('settings/security', $props);
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $user = auth()->user() ?? abort(HttpResponse::HTTP_UNAUTHORIZED);

        $payload = $request->validated();

        $user->update([
            'password' => $payload['password'],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('translations.settings.password_updated')]);

        return back();
    }
}
