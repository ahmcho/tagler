<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModuleUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Switches a module on or off, from the "Modules" tab of the application settings.
 */
class ModuleController extends Controller
{
    public function update(ModuleUpdateRequest $request, ModuleEnum $module): RedirectResponse
    {
        abort_unless($module->isToggleable(), HttpResponse::HTTP_FORBIDDEN, __('modules.always_on'));

        $request->boolean('enabled') ? modules($module)->enable() : modules($module)->disable();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('translations.common.operation_success')]);

        return to_route('settings.index');
    }
}
