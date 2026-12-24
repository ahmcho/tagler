<?php

namespace Tagler\Modules\Settings\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Models\Setting;
use Tagler\Modules\Settings\Requests\SettingUpdateRequest;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tagler\Modules\Settings\Support\BackendPath;

class SettingController extends Controller
{
    public function __construct(private readonly SettingServiceContract $settingService) {}

    /**
     * Show the application settings page.
     */
    public function index(): Response
    {
        $this->authorize('viewAny', Setting::class);

        return Inertia::render('settings/application', [
            'tabs' => $this->settingService->tabs(),
            'fields' => $this->settingService->fields(),
            'modules' => modules()->info(),
        ]);
    }

    /**
     * Save the application settings. A new backend path needs a full page load, because the open page has the old URLs.
     */
    public function update(SettingUpdateRequest $request): HttpResponse
    {
        $this->authorize('update', Setting::class);

        $payload = $request->validated();

        $backendPath = BackendPath::current();

        $this->settingService->setMany($payload['settings']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('translations.common.operation_success')]);

        return BackendPath::current() === $backendPath
            ? to_route('settings.index')
            : Inertia::location(route('settings.index'));
    }

    /**
     * Reset a file setting to its bundled default.
     */
    public function resetFile(SettingKeyEnum $key): RedirectResponse
    {
        $this->authorize('update', Setting::class);

        abort_unless($key->type() === InputValueTypeEnum::File, HttpResponse::HTTP_NOT_FOUND);

        $this->settingService->resetFile($key);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('translations.common.operation_success')]);

        return to_route('settings.index');
    }
}
