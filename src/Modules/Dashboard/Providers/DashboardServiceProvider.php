<?php

namespace Tagler\Modules\Dashboard\Providers;

use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Dashboard\Services\Contracts\DashboardServiceContract;
use Tagler\Modules\Dashboard\Services\DashboardService;

/**
 * Shows numbers from the other modules. It has no models and no permissions of its own.
 */
class DashboardServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        DashboardServiceContract::class => DashboardService::class,
    ];
}
