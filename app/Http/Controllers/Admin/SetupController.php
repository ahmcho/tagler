<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\SetupServiceContract;
use App\Http\Controllers\Controller;
use App\Http\Middleware\RedirectToSetup;
use App\Http\Requests\SetupRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The first screen of a new installation. It has no user to authorize, so {@see RedirectToSetup} closes it as soon as
 * the first user exists.
 */
class SetupController extends Controller
{
    public function __construct(private readonly SetupServiceContract $setupService) {}

    public function show(): Response
    {
        return Inertia::render('setup', [
            'fields' => $this->setupService->fields(),
            'modules' => modules()->info(),
        ]);
    }

    /**
     * Validates the form before the page opens the modules step. It saves nothing.
     */
    public function check(SetupRequest $request): RedirectResponse
    {
        return to_route('setup.show');
    }

    /**
     * A full page load opens the dashboard, because the backend path can be new.
     */
    public function store(SetupRequest $request): HttpResponse
    {
        $payload = $request->validated();

        auth()->login($this->setupService->complete($payload));
        $request->session()->regenerate();

        return Inertia::location(route('dashboard'));
    }
}
