<?php

namespace Tagler\Modules\Meta\Providers;

use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Observers\MediaSeoObserver;
use Tagler\Modules\Meta\Observers\SettingSeoObserver;
use Tagler\Modules\Meta\Repositories\Contracts\SeoMetaRepositoryContract;
use Tagler\Modules\Meta\Repositories\SeoMetaRepository;
use Tagler\Modules\Settings\Models\Setting;

/**
 * Search and social meta for any owner model. An owner uses `HasSeoMeta`, implements `SeoMetableContract`, and its
 * own module registers its morph alias.
 */
class MetaServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        SeoMetaRepositoryContract::class => SeoMetaRepository::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Media::observe(MediaSeoObserver::class);
        Setting::observe(SettingSeoObserver::class);
    }
}
