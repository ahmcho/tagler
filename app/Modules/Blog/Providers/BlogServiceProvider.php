<?php

namespace App\Modules\Blog\Providers;

use App\Modules\Auth\Support\AbilityRegistry;
use App\Modules\Auth\Support\PermissionRegistry;
use App\Modules\Blog\Console\Commands\PublishScheduledPosts;
use App\Modules\Blog\Models\Category;
use App\Modules\Blog\Models\Post;
use App\Modules\Blog\Models\Series;
use App\Modules\Blog\Models\Tag;
use App\Modules\Blog\Observers\CoverMediaObserver;
use App\Modules\Blog\Repositories\CategoryRepository;
use App\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use App\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use App\Modules\Blog\Repositories\Contracts\PostRevisionRepositoryContract;
use App\Modules\Blog\Repositories\Contracts\SeriesRepositoryContract;
use App\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use App\Modules\Blog\Repositories\PostRepository;
use App\Modules\Blog\Repositories\PostRevisionRepository;
use App\Modules\Blog\Repositories\SeriesRepository;
use App\Modules\Blog\Repositories\TagRepository;
use App\Modules\Blog\Services\CategoryService;
use App\Modules\Blog\Services\Contracts\CategoryServiceContract;
use App\Modules\Blog\Services\Contracts\PostServiceContract;
use App\Modules\Blog\Services\Contracts\SeriesServiceContract;
use App\Modules\Blog\Services\Contracts\TagServiceContract;
use App\Modules\Blog\Services\PostService;
use App\Modules\Blog\Services\SeriesService;
use App\Modules\Blog\Services\TagService;
use App\Modules\Blog\Support\PublicPostCache;
use App\Modules\Media\Models\Media;
use App\Modules\Meta\Events\SeoDefaultsChanged;
use Crud\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;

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
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        PostServiceContract::class => PostService::class,
        SeriesServiceContract::class => SeriesService::class,
        CategoryServiceContract::class => CategoryService::class,
        TagServiceContract::class => TagService::class,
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
            ['name' => 'blog.index', 'description' => 'View the post list'],
            ['name' => 'blog.store', 'description' => 'Create posts'],
            ['name' => 'blog.update', 'description' => 'Edit posts'],
            ['name' => 'blog.destroy', 'description' => 'Delete posts'],
            ['name' => 'blog.publish', 'description' => 'Publish and unpublish posts'],
            ['name' => 'series.index', 'description' => 'View the series list'],
            ['name' => 'series.store', 'description' => 'Create series'],
            ['name' => 'series.update', 'description' => 'Edit series and reorder their parts'],
            ['name' => 'series.destroy', 'description' => 'Delete series'],
            ['name' => 'categories.index', 'description' => 'View the category list'],
            ['name' => 'categories.store', 'description' => 'Create categories'],
            ['name' => 'categories.update', 'description' => 'Edit categories'],
            ['name' => 'categories.destroy', 'description' => 'Delete categories'],
            ['name' => 'tags.index', 'description' => 'View the tag list'],
            ['name' => 'tags.store', 'description' => 'Create tags'],
            ['name' => 'tags.update', 'description' => 'Edit tags'],
            ['name' => 'tags.destroy', 'description' => 'Delete tags'],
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
            'categories.index' => [Category::class, 'viewAny'],
            'categories.store' => [Category::class, 'create'],
            'tags.index' => [Tag::class, 'viewAny'],
            'tags.store' => [Tag::class, 'create'],
        ]);
    }
}
