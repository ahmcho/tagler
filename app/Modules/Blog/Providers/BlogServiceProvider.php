<?php

namespace App\Modules\Blog\Providers;

use App\Modules\Auth\Support\AbilityRegistry;
use App\Modules\Auth\Support\PermissionRegistry;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Models\Series;
use App\Modules\Blog\Support\PublicPostCache;
use App\Modules\Meta\Events\SeoDefaultsChanged;
use Crud\Providers\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;

class BlogServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/blog.php', 'modules.blog');

        Relation::morphMap(['post' => Post::class, 'series' => Series::class]);
        Event::listen(SeoDefaultsChanged::class, fn () => $this->app->make(PublicPostCache::class)->flushAll());

        $this->registerPermissions();
        $this->registerAbilities();
    }

    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'blog.index', 'description' => 'View the post list'],
            ['name' => 'blog.store', 'description' => 'Create posts'],
            ['name' => 'blog.update', 'description' => 'Edit posts'],
            ['name' => 'blog.destroy', 'description' => 'Delete posts'],
            ['name' => 'blog.publish', 'description' => 'Publish and unpublish posts'],
            ['name' => 'series.index', 'description' => 'View the series list'],
            ['name' => 'series.store', 'description' => 'Create series'],
            ['name' => 'series.update', 'description' => 'Edit series and reorder their parts'],
            ['name' => 'series.destroy', 'description' => 'Delete series'],
        ]);
    }

    /**
     * Only class-level checks belong here. Row-level checks reach the frontend through each resource's `can` object.
     */
    private function registerAbilities(): void
    {
        app(AbilityRegistry::class)->register([
            'blog.index' => [Post::class, 'viewAny'],
            'blog.store' => [Post::class, 'create'],
            'series.index' => [Series::class, 'viewAny'],
            'series.store' => [Series::class, 'create'],
        ]);
    }
}
