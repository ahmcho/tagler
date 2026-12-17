<?php

namespace Tagler\Modules\Media\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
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
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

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
            ['name' => 'media.index', 'description' => 'View the media library'],
            ['name' => 'media.store', 'description' => 'Upload media files'],
            ['name' => 'media.update', 'description' => 'Edit media details and move files'],
            ['name' => 'media.visibility', 'description' => 'Change media visibility'],
            ['name' => 'media.destroy', 'description' => 'Move media to the trash, restore it'],
            ['name' => 'media.purge', 'description' => 'Permanently delete media'],
            ['name' => 'media.folders', 'description' => 'Create, rename, move and delete media folders'],
        ]);
    }
}
