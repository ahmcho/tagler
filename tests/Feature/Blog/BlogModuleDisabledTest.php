<?php

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->locale = config('app.locale');
    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

/**
 * @return array<string, RoutingRoute> "METHOD uri" => route, for every route of a Blog controller folder
 */
function blogRoutes(string $folder): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route): bool => str_starts_with($route->getActionName(), "Tagler\\Modules\\Blog\\Controllers\\{$folder}\\"))
        ->keyBy(fn (RoutingRoute $route): string => $route->methods()[0].' '.$route->uri())
        ->all();
}

/**
 * @return array<string, mixed>
 */
function saveSettings(array $changes = []): mixed
{
    $settings = collect(SettingKeyEnum::cases())
        ->reject(fn (SettingKeyEnum $key): bool => in_array($key, [SettingKeyEnum::AppLogo, SettingKeyEnum::Favicon, SettingKeyEnum::BlogPostsPerPage], true))
        ->mapWithKeys(fn (SettingKeyEnum $key): array => [$key->value => $key->defaultValue()])
        ->all();

    return test()->actingAs(test()->admin)->put(route('settings.update'), ['settings' => [...$settings, ...$changes]]);
}

test('every admin route of the blog is denied for an admin and says why', function (): void {
    $models = [
        'post' => Post::factory()->withTranslation($this->locale)->create()->id,
        'series' => Series::factory()->create()->id,
        'category' => Category::factory()->create()->id,
        'tag' => Tag::factory()->create()->id,
        'locale' => $this->locale,
        'source' => BlogImportSourceEnum::October->value,
    ];
    modules('blog')->disable();
    $routes = blogRoutes('Admin');

    expect(count($routes))->toBeGreaterThan(30);

    foreach ($routes as $name => $route) {
        $url = route($route->getName(), array_intersect_key($models, array_flip($route->parameterNames())));

        $response = $this->actingAs($this->admin)->json($route->methods()[0], $url);

        expect($response->status())->toBe(403, $name)
            ->and($response->json('message'))->toBe(__('modules.disabled'), $name);
    }
});

test('the 403 page shows the reason', function (): void {
    modules('blog')->disable();

    $this->actingAs($this->admin)->get(route('posts.index'))
        ->assertForbidden()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('errors/error')
            ->where('message', __('modules.disabled')));
});

test('every public route of the blog gives the 404 page of the theme', function (): void {
    ThemeFixtures::activateProbe();
    $post = Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();
    $routes = blogRoutes('Public');
    $parameters = ['locale' => $this->locale, 'slug' => 'hello', 'post' => $post->id];

    $this->get("/{$this->locale}/blog/hello")->assertOk();
    modules('blog')->disable();

    expect($routes)->toHaveCount(7);

    foreach ($routes as $name => $route) {
        $response = $this->call($route->methods()[0], route($route->getName(), array_intersect_key($parameters, array_flip($route->parameterNames()))));

        expect($response->status())->toBe(404, $name)
            ->and(data_get(ThemeFixtures::context($response), 'page.title'))->toBe(__('pages.public.not_found_title'), $name);
    }

    $this->get(URL::signedRoute('blog.preview.show', ['post' => $post->id, 'locale' => $this->locale]))->assertNotFound();

    modules('blog')->enable();
    $this->get("/{$this->locale}/blog/hello")->assertOk();
});

test('the abilities of the blog are off in the UI and the permissions stay', function (): void {
    modules('blog')->disable();

    $this->actingAs($this->admin)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('can', fn ($can): bool => $can['blog.index'] === false && $can['tags.index'] === false && $can['pages.index'] === true)
        ->where('topPosts', null)
        ->missing('counts.posts')
        ->has('counts.pages'));

    expect($this->admin->fresh()->hasPermissionTo('blog.index'))->toBeTrue();
});

test('the theme preview list has no blog entries', function (): void {
    ThemeFixtures::activateProbe();
    Post::factory()->withTranslation($this->locale, ['slug' => 'hello'])->create();
    $keys = fn (): array => array_column(app(ThemeSourceServiceContract::class)->previewPages($this->locale), 'key');

    expect($keys())->toContain('blog', 'post');

    modules('blog')->disable();

    expect($keys())->not->toContain('blog')->not->toContain('post')->toContain('home', 'not_found');
});

test('a due post waits until the module is on again', function (): void {
    $post = Post::factory()->create(['status' => PostStatusEnum::Scheduled, 'publish_date' => now()->subMinute()]);
    modules('blog')->disable();

    $this->artisan('tagler:blog:publish-scheduled')->assertSuccessful();
    expect($post->fresh()->status)->toBe(PostStatusEnum::Scheduled);

    modules('blog')->enable();

    $this->artisan('tagler:blog:publish-scheduled')->assertSuccessful();
    expect($post->fresh()->status)->toBe(PostStatusEnum::Published);
});

test('nobody can join the import channel', function (): void {
    $join = Broadcast::driver()->getChannels()->get('blog-import.{id}');

    expect($join($this->admin, $this->admin->id))->toBeTrue();

    modules('blog')->disable();

    expect($join($this->admin, $this->admin->id))->toBeFalse();
});

test('the settings page hides the blog tab, saves without it and keeps its value', function (): void {
    $settings = app(SettingServiceContract::class);
    $settings->setMany([SettingKeyEnum::BlogPostsPerPage->value => '25']);
    modules('blog')->disable();

    expect(array_column($settings->tabs(), 'value'))->not->toContain('blog')
        ->and(array_column($settings->fields(), 'key'))->not->toContain('blog_posts_per_page');

    saveSettings(['blog_posts_per_page' => '50'])->assertSessionHasNoErrors();
    expect($settings->string(SettingKeyEnum::BlogPostsPerPage))->toBe('25');

    modules('blog')->enable();

    expect(array_column($settings->tabs(), 'value'))->toContain('blog');
    saveSettings()->assertSessionHasErrors('settings.blog_posts_per_page');
    saveSettings(['blog_posts_per_page' => '50'])->assertSessionHasNoErrors();
    expect($settings->string(SettingKeyEnum::BlogPostsPerPage))->toBe('50');
});
