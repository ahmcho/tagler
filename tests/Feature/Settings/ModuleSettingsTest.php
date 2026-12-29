<?php

use App\Enums\ModuleEnum;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

test('the settings page lists only the toggleable modules', function (): void {
    $this->actingAs($this->admin)->get(route('settings.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('modules', 2)
        ->where('modules.0.name', 'blog')
        ->where('modules.0.is_enabled', true)
        ->where('modules.1.name', 'notifications')
        ->where('modules.1.is_enabled', false));
});

test('an admin switches a module off and on', function (): void {
    $url = route('modules.update', ModuleEnum::Blog);

    $this->actingAs($this->admin)->patch($url, ['enabled' => false])->assertRedirect(route('settings.index'));
    expect(modules('blog')->isDisabled())->toBeTrue();

    $this->patch($url, ['enabled' => true])->assertRedirect(route('settings.index'));
    expect(modules('blog')->isEnabled())->toBeTrue();
});

test('the new state is required', function (): void {
    $this->actingAs($this->admin)->patch(route('modules.update', ModuleEnum::Blog))->assertSessionHasErrors('enabled');
});

test('an always-on module and an unknown module are refused', function (): void {
    $this->actingAs($this->admin)->patch(route('modules.update', ModuleEnum::Media), ['enabled' => false])->assertForbidden();
    $this->patch('/admin/modules/unknown', ['enabled' => false])->assertNotFound();
});

test('a guest and a user who cannot manage settings change nothing', function (): void {
    $url = route('modules.update', ModuleEnum::Blog);

    $this->patch($url, ['enabled' => false])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->patch($url, ['enabled' => false])->assertForbidden();

    expect(modules('blog')->isEnabled())->toBeTrue();
});
