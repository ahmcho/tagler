<?php

use App\Http\Middleware\SetAdminLocale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Testing\AssertableInertia;
use Tests\Support\ThemeFixtures;

test('a signed-in user switches the admin language for the account and the session', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('locale.update'), ['locale' => 'ru'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(SetAdminLocale::SESSION_KEY, 'ru');

    expect($user->fresh()->locale)->toBe('ru');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('locale', 'ru')
            ->where('translations.common.language', 'Язык'));
});

test('the account language wins over the session language', function (): void {
    $user = User::factory()->create(['locale' => 'az']);

    $this->actingAs($user)
        ->withSession([SetAdminLocale::SESSION_KEY => 'ru'])
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('locale', 'az'));
});

test('a guest switches the language of the login pages through the session', function (): void {
    $this->from(route('login'))
        ->put(route('locale.update'), ['locale' => 'az'])
        ->assertRedirect(route('login'))
        ->assertSessionHas(SetAdminLocale::SESSION_KEY, 'az');

    $this->get(route('login'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('locale', 'az'));
});

test('an unsupported language is refused', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('locale.update'), ['locale' => 'de'])
        ->assertSessionHasErrors(['locale' => 'The selected Language is invalid.']);

    expect($user->fresh()->locale)->toBeNull();
});

test('the public site keeps its own locale', function (): void {
    $request = Request::create('/en/about');
    $request->setLaravelSession(app('session.store'));
    $request->session()->put(SetAdminLocale::SESSION_KEY, 'ru');
    app()->setLocale('en');

    (new SetAdminLocale)->handle($request, fn (): Response => new Response);

    expect(app()->getLocale())->toBe('en');
});

test('the public site gets no admin strings or languages', function (): void {
    ThemeFixtures::activateDefault();

    $this->get('/en/missing')
        ->assertNotFound()
        ->assertDontSee('data-page', false)
        ->assertDontSee('supportedLocales', false);
});
