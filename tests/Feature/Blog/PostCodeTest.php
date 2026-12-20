<?php

use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    ThemeFixtures::activateProbe();

    $this->codePath = sys_get_temp_dir().'/tagler-post-code-tests';
    config(['modules.pages.code.enabled' => true, 'modules.pages.code.path' => $this->codePath]);
    $this->locale = config('app.locale');
});

afterEach(function (): void {
    File::deleteDirectory($this->codePath);
});

function postWithCode(string $code): Post
{
    return Post::factory()->withTranslation(config('app.locale'), ['title' => 'Hello', 'slug' => 'hello'])->create(['code' => $code]);
}

/**
 * A valid store payload with the given post fields.
 *
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function codePostPayload(array $fields = []): array
{
    $locales = array_column(config('app.supported_locales'), 'code');
    $translations = array_fill_keys($locales, ['title' => null, 'slug' => null, 'excerpt' => null, 'body' => null]);
    $translations[config('app.locale')] = ['title' => 'Hello', 'slug' => 'hello'];

    return ['status' => 'published', 'publish_date' => '2026-01-10', 'publish_time' => '09:00', 'translations' => $translations, ...$fields];
}

test('variables set by a post code section reach the theme, with the post as $this->post', function (): void {
    postWithCode(<<<'PHP'
        public function onStart(): void
        {
            $this['greeting'] = 'Post '.$this->post->getKey().', page '.var_export($this->page, true);
        }
        PHP);

    $context = ThemeFixtures::context($this->get("/{$this->locale}/blog/hello")->assertOk());

    expect($context['greeting'])->toBe('Post '.Post::query()->value('id').', page NULL')
        ->and($context['page']['title'])->toBe('Hello');
});

test('a post code section can redirect', function (): void {
    postWithCode('public function onInit() { return redirect("/elsewhere"); }');

    $this->get("/{$this->locale}/blog/hello")->assertRedirect('/elsewhere');
});

test('a post on{Event} handler answers an AJAX POST with JSON', function (): void {
    postWithCode(<<<'PHP'
        public function onLike(): void { $this['likes'] = 1 + (int) $this->request->input('base'); }
        PHP);

    $this->postJson("/{$this->locale}/blog/hello", ['base' => 41], ['X-Tagler-Handler' => 'onLike'])
        ->assertOk()
        ->assertExactJson(['likes' => 42]);
});

test('an admin saves the post code section, and the revision holds it', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->post(route('posts.store'), codePostPayload(['code' => 'public function onStart(): void {}']))
        ->assertSessionHasNoErrors();

    $post = Post::query()->latest('id')->firstOrFail();

    expect($post->code)->toBe('public function onStart(): void {}')
        ->and(PostRevision::query()->where('post_id', $post->id)->latest('id')->firstOrFail()->snapshot['code'])->toBe('public function onStart(): void {}');
});

test('a post code section with a syntax error is rejected', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->post(route('posts.store'), codePostPayload(['code' => 'public function onStart(): void {']))
        ->assertSessionHasErrors('code');
});

test('a user without blog.code neither sees nor changes the post code section', function (): void {
    $post = postWithCode('public function onStart(): void {}');
    $editor = User::factory()->create();
    $editor->assignRole(Role::create(['name' => 'Blog editor', 'guard_name' => 'web'])->givePermissionTo(['blog.index', 'blog.store', 'blog.update']));

    $this->actingAs($editor)
        ->get(route('posts.edit', $post))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('codeField', null)->where('model.code', null));

    $this->actingAs($editor)
        ->put(route('posts.update', $post), codePostPayload(['code' => 'public function onInit() { return redirect("/x"); }']))
        ->assertSessionHasNoErrors();

    expect($post->fresh()->code)->toBe('public function onStart(): void {}');
});
