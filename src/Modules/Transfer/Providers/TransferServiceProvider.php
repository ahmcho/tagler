<?php

namespace Tagler\Modules\Transfer\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
use Tagler\Modules\Transfer\Console\Commands\ExportCommand;
use Tagler\Modules\Transfer\Console\Commands\ImportCommand;
use Tagler\Modules\Transfer\Repositories\Contracts\TransferRepositoryContract;
use Tagler\Modules\Transfer\Repositories\TransferRepository;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;
use Tagler\Modules\Transfer\Services\TransferService;
use Tagler\Modules\Transfer\Support\TransferRun;

/**
 * Moves the content of the CMS to another server with one zip file.
 */
class TransferServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        TransferRepositoryContract::class => TransferRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        TransferServiceContract::class => TransferService::class,
    ];

    public function boot(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/transfer.php', 'modules.transfer');

        app(PermissionRegistry::class)->register([
            ['name' => 'transfer.export', 'description' => 'permissions.descriptions.transfer_export'],
            ['name' => 'transfer.import', 'description' => 'permissions.descriptions.transfer_import'],
        ]);

        app(AbilityRegistry::class)->register([
            'transfer.index' => [TransferRun::class, 'viewAny'],
            'transfer.export' => [TransferRun::class, 'export'],
            'transfer.import' => [TransferRun::class, 'import'],
        ]);

        $this->commands([ExportCommand::class, ImportCommand::class]);

        Broadcast::channel('transfer', fn (User $user): bool => $user->can('viewAny', TransferRun::class));
    }
}
