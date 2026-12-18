<?php

namespace Tagler\Modules\Auth\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Tagler\Modules\Auth\Requests\LocaleUpdateRequest;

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
        auth()->user()?->update(['locale' => $payload['locale']]);

        return back();
    }
}
