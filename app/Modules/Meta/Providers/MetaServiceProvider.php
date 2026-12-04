<?php

namespace App\Modules\Meta\Providers;

use App\Modules\Media\Models\Media;
use App\Modules\Meta\Observers\MediaSeoObserver;
use App\Modules\Meta\Observers\SettingSeoObserver;
use App\Modules\Meta\Repositories\Contracts\SeoMetaRepositoryContract;
use App\Modules\Meta\Repositories\SeoMetaRepository;
use App\Modules\Settings\Models\Setting;
use Crud\Providers\ModuleServiceProvider;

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
