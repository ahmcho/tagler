<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Requests\LocaleUpdateRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    /**
     * Switches the admin interface language. The session keeps it for guests; a signed-in user also keeps it
     * on the account, so it follows them to other browsers.
     */
    public function update(LocaleUpdateRequest $request): RedirectResponse
    {
        $payload = $request->validated();

        $request->session()->put('locale', $payload['locale']);
        $request->user()?->update(['locale' => $payload['locale']]);

        return back();
    }
}
