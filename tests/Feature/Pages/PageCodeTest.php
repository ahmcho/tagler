<?php

use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Pages\Exceptions\PageCodeException;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tagler\Modules\Pages\Support\PageCode\PageCodeRunner;
use Tests\Support\PageFixtures;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    ThemeFixtures::activateProbe();

    $this->codePath = sys_get_temp_dir().'/tagler-page-code-tests';
    config(['modules.pages.code.enabled' => true, 'modules.pages.code.path' => $this->codePath]);
    $this->locale = config('app.locale');
});

afterEach(function (): void {
    File::deleteDirectory($this->codePath);
});

function codeAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

function pageEditorWithoutCode(): User
{
    Role::create(['name' => 'Page editor', 'guard_name' => 'web'])->givePermissionTo(['pages.index', 'pages.store', 'pages.update']);

    $user = User::factory()->create();
    $user->assignRole('Page editor');

    return $user;
}

function pageWithCode(string $code): Page
{
    $page = PageFixtures::create([], ['slug' => 'about', 'path' => 'about', 'title' => 'About']);
    $page->update(['code' => $code]);

    return $page;
}

test('variables set by the code section reach the theme', function (): void {
    pageWithCode(<<<'PHP'
        public function onStart(): void
        {
            $this['greeting'] = 'Hello from '.$this->page->translationFor($this->locale)->title;
        }
        PHP);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/about")->assertOk())['greeting'])->toBe('Hello from About');
});

test('a lifecycle method gets its type-hinted services from the container', function (): void {
    pageWithCode(<<<'PHP'
        public function onStart(\Illuminate\Http\Request $request): void { $this['path'] = $request->path(); }
        PHP);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/about"))['path'])->toBe("{$this->locale}/about");
});

test('the lifecycle methods run in the order onInit, onStart, onEnd', function (): void {
    pageWithCode(<<<'PHP'
        public function onEnd(): void { $this['steps'] = [...$this['steps'], 'end']; }
        public function onStart(): void { $this['steps'] = [...$this['steps'], 'start']; }
        public function onInit(): void { $this['steps'] = ['init']; }
        PHP);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/about"))['steps'])->toBe(['init', 'start', 'end']);
});

test('use imports at the top of the code section work', function (): void {
    pageWithCode(<<<'PHP'
        use Illuminate\Support\Str;

        public function onStart(): void
        {
            $this['shout'] = Str::upper('hi');
        }
        PHP);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/about"))['shout'])->toBe('HI');
});

test('models and collections reach the theme as plain arrays', function (): void {
    pageWithCode(<<<'PHP'
        public function onStart(): void
        {
            $this['pages'] = \Tagler\Modules\Pages\Models\Page::query()->get(['id']);
        }
        PHP);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/about"))['pages'])->toBe([['id' => Page::query()->value('id')]]);
});

test('a variable cannot replace the page props', function (): void {
    pageWithCode(<<<'PHP'
        public function onStart(): void { $this['page'] = ['title' => 'Hijacked']; }
        PHP);

    expect(ThemeFixtures::context($this->get("/{$this->locale}/about"))['page']['title'])->toBe('About');
});

test('a lifecycle method that returns a response replaces the page', function (): void {
    pageWithCode(<<<'PHP'
        public function onInit() { return redirect('/elsewhere'); }
        public function onStart(): void { throw new \RuntimeException('onStart must not run'); }
        PHP);

    $this->get("/{$this->locale}/about")->assertRedirect('/elsewhere');
});

test('abort in the code section gives that HTTP status', function (): void {
    pageWithCode(<<<'PHP'
        public function onStart(): void { abort(\Symfony\Component\HttpFoundation\Response::HTTP_GONE); }
        PHP);

    $this->get("/{$this->locale}/about")->assertGone();
});

test('the code section does not run while code sections are disabled', function (): void {
    config(['modules.pages.code.enabled' => false]);
    pageWithCode(<<<'PHP'
        public function onInit() { return redirect('/elsewhere'); }
        PHP);

    $this->get("/{$this->locale}/about")->assertOk();
});

test('an error in the code section names its line in the code section', function (): void {
    $page = pageWithCode(<<<'PHP'
        public function onStart(): void
        {
            $this['a'] = 1;
            throw new \RuntimeException('boom');
        }
        PHP);
    $page->load('translations');

    expect(fn () => app(PageCodeRunner::class)->run($page, $this->locale, request()))
        ->toThrow(PageCodeException::class, 'line 4: boom');
});

test('a form POST runs onInit, the handler, onStart and onEnd, then renders the page', function (): void {
    pageWithCode(<<<'PHP'
        public function onInit(): void { $this['steps'] = ['init']; }
        public function onSubmit(): void { $this['steps'] = [...$this['steps'], 'submit:'.$this->request->input('name')]; }
        public function onStart(): void { $this['steps'] = [...$this['steps'], 'start']; }
        public function onEnd(): void { $this['steps'] = [...$this['steps'], 'end']; }
        PHP);

    $response = $this->post("/{$this->locale}/about", ['_handler' => 'onSubmit', 'name' => 'Ada'])->assertOk();

    expect(ThemeFixtures::context($response)['steps'])->toBe(['init', 'submit:Ada', 'start', 'end'])
        ->and(ThemeFixtures::context($response)['page']['title'])->toBe('About');
});

test('an AJAX POST runs onInit and the handler and gets the variables as JSON', function (): void {
    pageWithCode(<<<'PHP'
        public function onInit(): void { $this['steps'] = ['init']; }
        public function onLoadMore(): void { $this['steps'] = [...$this['steps'], 'more']; }
        public function onStart(): void { $this['steps'] = [...$this['steps'], 'start']; }
        PHP);

    $this->postJson("/{$this->locale}/about", [], ['X-Tagler-Handler' => 'onLoadMore'])
        ->assertOk()
        ->assertExactJson(['steps' => ['init', 'more']]);
});

test('a handler that returns a response replaces the page', function (): void {
    pageWithCode(<<<'PHP'
        public function onSubmit() { return redirect('/thanks'); }
        PHP);

    $this->post("/{$this->locale}/about", ['_handler' => 'onSubmit'])->assertRedirect('/thanks');
});

test('a validation error in a handler goes back with the errors', function (): void {
    pageWithCode(<<<'PHP'
        public function onSubmit(): void { $this->request->validate(['email' => ['required', 'email']]); }
        PHP);

    $this->from("/{$this->locale}/about")
        ->post("/{$this->locale}/about", ['_handler' => 'onSubmit'])
        ->assertRedirect("/{$this->locale}/about")
        ->assertSessionHasErrors('email');
});

test('the theme gets the errors and the old input after a failed validation', function (): void {
    pageWithCode(<<<'PHP'
        public function onSubmit(): void { $this->request->validate(['email' => ['required', 'email']]); }
        PHP);

    $this->from("/{$this->locale}/about")->post("/{$this->locale}/about", ['_handler' => 'onSubmit', 'email' => 'not-an-email']);
    $context = ThemeFixtures::context($this->get("/{$this->locale}/about")->assertOk());

    expect($context['errors'])->toHaveKey('email')
        ->and($context['old'])->toMatchArray(['email' => 'not-an-email']);
});

test('the theme gets empty errors and old input when no form failed', function (): void {
    pageWithCode('');
    $context = ThemeFixtures::context($this->get("/{$this->locale}/about")->assertOk());

    expect($context['errors'])->toBe([])->and($context['old'])->toBe([]);
});

test('each page has its own handler rate limit', function (): void {
    config(['modules.pages.code.handler_rate_limit' => 2]);
    pageWithCode('public function onSubmit(): void {}');
    PageFixtures::create([], ['slug' => 'contact', 'path' => 'contact', 'title' => 'Contact'])
        ->update(['code' => 'public function onSubmit(): void {}']);

    $this->post("/{$this->locale}/about", ['_handler' => 'onSubmit'])->assertOk();
    $this->post("/{$this->locale}/about", ['_handler' => 'onSubmit'])->assertOk();
    $this->post("/{$this->locale}/about", ['_handler' => 'onSubmit'])->assertTooManyRequests();
    $this->post("/{$this->locale}/contact", ['_handler' => 'onSubmit'])->assertOk();
});

test('a POST that names no valid handler is a 404', function (string $handler): void {
    pageWithCode(<<<'PHP'
        public function onInit(): void {}
        public function onStart(): void {}
        public function onSubmit(): void {}
        protected function onSecret(): void {}
        PHP);

    $this->post("/{$this->locale}/about", ['_handler' => $handler])->assertNotFound();
})->with(['', 'onMissing', 'onInit', 'onStart', 'onEnd', 'onSecret', 'offsetSet', 'boot', 'onsubmit']);

test('a POST is a 404 while code sections are disabled', function (): void {
    config(['modules.pages.code.enabled' => false]);
    pageWithCode('public function onSubmit() { return redirect("/thanks"); }');

    $this->post("/{$this->locale}/about", ['_handler' => 'onSubmit'])->assertNotFound();
});

test('an admin saves the code section, and the revision holds it', function (): void {
    $code = "public function onStart(): void\n{\n    \$this['x'] = 1;\n}";

    $this->actingAs(codeAdmin())
        ->post(route('pages.store'), PageFixtures::payload(['code' => $code]))
        ->assertSessionHasNoErrors();

    $page = Page::query()->latest('id')->firstOrFail();

    expect($page->code)->toBe($code)
        ->and(PageRevision::query()->where('page_id', $page->id)->latest('id')->firstOrFail()->snapshot['code'])->toBe($code);
});

test('a code section with a syntax error is rejected with its line', function (): void {
    $this->actingAs(codeAdmin())
        ->post(route('pages.store'), PageFixtures::payload(['code' => "public function onStart(): void\n{\n    \$this['x'] = ;\n}"]))
        ->assertSessionHasErrors(['code' => __('pages.errors.code_syntax', ['line' => 3, 'message' => 'syntax error, unexpected token ";"'])]);
});

test('a user without the code permission neither sees nor changes the code section', function (): void {
    $page = pageWithCode('public function onStart(): void {}');
    $editor = pageEditorWithoutCode();

    $this->actingAs($editor)
        ->get(route('pages.edit', $page))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('codeField', null)
            ->where('model.code', null));

    $this->actingAs($editor)
        ->put(route('pages.update', $page), PageFixtures::payload(['code' => 'public function onInit() { return redirect("/x"); }']))
        ->assertSessionHasNoErrors();

    expect($page->fresh()->code)->toBe('public function onStart(): void {}');
});

test('an admin gets the code section editor only while code sections are enabled', function (bool $enabled): void {
    config(['modules.pages.code.enabled' => $enabled]);
    $page = pageWithCode('public function onStart(): void {}');

    $this->actingAs(codeAdmin())
        ->get(route('pages.edit', $page))
        ->assertInertia(fn (Assert $inertia) => $enabled
            ? $inertia->where('codeField.label', __('pages.form.code'))->where('model.code', 'public function onStart(): void {}')
            : $inertia->where('codeField', null)->where('model.code', null));
})->with([true, false]);
