<?php

namespace Tagler\Modules\Blog\Providers;

use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
use Tagler\Modules\Blog\Console\Commands\PublishScheduledPosts;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Blog\Observers\CoverMediaObserver;
use Tagler\Modules\Blog\Repositories\BlogImportDumpRepository;
use Tagler\Modules\Blog\Repositories\CategoryRepository;
use Tagler\Modules\Blog\Repositories\Contracts\BlogImportDumpRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\PostRevisionRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\SeriesRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use Tagler\Modules\Blog\Repositories\PostRepository;
use Tagler\Modules\Blog\Repositories\PostRevisionRepository;
use Tagler\Modules\Blog\Repositories\SeriesRepository;
use Tagler\Modules\Blog\Repositories\TagRepository;
use Tagler\Modules\Blog\Services\BlogDumpServer;
use Tagler\Modules\Blog\Services\BlogDumpService;
use Tagler\Modules\Blog\Services\BlogImportService;
use Tagler\Modules\Blog\Services\CategoryService;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServerContract;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServiceContract;
use Tagler\Modules\Blog\Services\Contracts\BlogImportServiceContract;
use Tagler\Modules\Blog\Services\Contracts\CategoryServiceContract;
use Tagler\Modules\Blog\Services\Contracts\PostServiceContract;
use Tagler\Modules\Blog\Services\Contracts\SeriesServiceContract;
use Tagler\Modules\Blog\Services\Contracts\TagServiceContract;
use Tagler\Modules\Blog\Services\PostService;
use Tagler\Modules\Blog\Services\SeriesService;
use Tagler\Modules\Blog\Services\TagService;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Events\SeoDefaultsChanged;

class BlogServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        PostRepositoryContract::class => PostRepository::class,
        PostRevisionRepositoryContract::class => PostRevisionRepository::class,
        SeriesRepositoryContract::class => SeriesRepository::class,
        CategoryRepositoryContract::class => CategoryRepository::class,
        TagRepositoryContract::class => TagRepository::class,
        BlogImportDumpRepositoryContract::class => BlogImportDumpRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        PostServiceContract::class => PostService::class,
        SeriesServiceContract::class => SeriesService::class,
        CategoryServiceContract::class => CategoryService::class,
        TagServiceContract::class => TagService::class,
        BlogImportServiceContract::class => BlogImportService::class,
        BlogDumpServiceContract::class => BlogDumpService::class,
        BlogDumpServerContract::class => BlogDumpServer::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/blog.php', 'modules.blog');

        Relation::morphMap(['post' => Post::class, 'series' => Series::class, 'category' => Category::class, 'tag' => Tag::class]);
        Event::listen(SeoDefaultsChanged::class, fn () => $this->app->make(PublicPostCache::class)->flushAll());
        Media::observe(CoverMediaObserver::class);

        $this->registerPermissions();
        $this->registerAbilities();
        $this->registerConsole();

        Broadcast::channel('blog-import.{id}', fn (User $user, int $id): bool => modules(ModuleEnum::Blog)->isEnabled() && $user->id === $id && $user->can('blog.import'));
    }

    private function registerConsole(): void
    {
        $this->commands([PublishScheduledPosts::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(PublishScheduledPosts::class)->everyMinute()->withoutOverlapping();
        });
    }

    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'blog.index', 'description' => 'permissions.descriptions.blog_index'],
            ['name' => 'blog.store', 'description' => 'permissions.descriptions.blog_store'],
            ['name' => 'blog.update', 'description' => 'permissions.descriptions.blog_update'],
            ['name' => 'blog.destroy', 'description' => 'permissions.descriptions.blog_destroy'],
            ['name' => 'blog.publish', 'description' => 'permissions.descriptions.blog_publish'],
            ['name' => 'blog.code', 'description' => 'permissions.descriptions.blog_code'],
            ['name' => 'blog.import', 'description' => 'permissions.descriptions.blog_import'],
            ['name' => 'series.index', 'description' => 'permissions.descriptions.series_index'],
            ['name' => 'series.store', 'description' => 'permissions.descriptions.series_store'],
            ['name' => 'series.update', 'description' => 'permissions.descriptions.series_update'],
            ['name' => 'series.destroy', 'description' => 'permissions.descriptions.series_destroy'],
            ['name' => 'categories.index', 'description' => 'permissions.descriptions.categories_index'],
            ['name' => 'categories.store', 'description' => 'permissions.descriptions.categories_store'],
            ['name' => 'categories.update', 'description' => 'permissions.descriptions.categories_update'],
            ['name' => 'categories.destroy', 'description' => 'permissions.descriptions.categories_destroy'],
            ['name' => 'tags.index', 'description' => 'permissions.descriptions.tags_index'],
            ['name' => 'tags.store', 'description' => 'permissions.descriptions.tags_store'],
            ['name' => 'tags.update', 'description' => 'permissions.descriptions.tags_update'],
            ['name' => 'tags.destroy', 'description' => 'permissions.descriptions.tags_destroy'],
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
            'blog.import' => [Post::class, 'import'],
            'series.index' => [Series::class, 'viewAny'],
            'series.store' => [Series::class, 'create'],
            'categories.index' => [Category::class, 'viewAny'],
            'categories.store' => [Category::class, 'create'],
            'categories.reorder' => [Category::class, 'reorder'],
            'tags.index' => [Tag::class, 'viewAny'],
            'tags.store' => [Tag::class, 'create'],
        ]);
    }
}
