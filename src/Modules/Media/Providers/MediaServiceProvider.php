<?php

namespace Tagler\Modules\Media\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\RateLimiter;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
use Tagler\Modules\Media\Console\Commands\ClearUploadsCommand;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaFolderRepositoryContract;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Repositories\MediaFolderRepository;
use Tagler\Modules\Media\Repositories\MediaRepository;
use Tagler\Modules\Media\Services\Contracts\MediaBatchServiceContract;
use Tagler\Modules\Media\Services\Contracts\MediaFolderServiceContract;
use Tagler\Modules\Media\Services\Contracts\MediaServiceContract;
use Tagler\Modules\Media\Services\MediaBatchService;
use Tagler\Modules\Media\Services\MediaFolderService;
use Tagler\Modules\Media\Services\MediaService;

class MediaServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        MediaRepositoryContract::class => MediaRepository::class,
        MediaFolderRepositoryContract::class => MediaFolderRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        MediaServiceContract::class => MediaService::class,
        MediaFolderServiceContract::class => MediaFolderService::class,
        MediaBatchServiceContract::class => MediaBatchService::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/media.php', 'modules.media');

        RateLimiter::for('media-uploads', fn ($request): Limit => Limit::perMinute(60)
            ->by((string) (auth()->id() ?? $request->ip())));

        $this->commands([ClearUploadsCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(ClearUploadsCommand::class)->hourly()->withoutOverlapping();
        });

        app(AbilityRegistry::class)->register([
            'media.index' => [Media::class, 'viewAny'],
            'media.store' => [Media::class, 'create'],
            'media.update' => 'media.update',
            'media.visibility' => 'media.visibility',
            'media.destroy' => 'media.destroy',
            'media.purge' => 'media.purge',
            'media.folders' => 'media.folders',
        ]);

        app(PermissionRegistry::class)->register([
            ['name' => 'media.index', 'description' => 'permissions.descriptions.media_index'],
            ['name' => 'media.store', 'description' => 'permissions.descriptions.media_store'],
            ['name' => 'media.update', 'description' => 'permissions.descriptions.media_update'],
            ['name' => 'media.visibility', 'description' => 'permissions.descriptions.media_visibility'],
            ['name' => 'media.destroy', 'description' => 'permissions.descriptions.media_destroy'],
            ['name' => 'media.purge', 'description' => 'permissions.descriptions.media_purge'],
            ['name' => 'media.folders', 'description' => 'permissions.descriptions.media_folders'],
        ]);
    }
}
