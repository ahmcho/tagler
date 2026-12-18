<?php

use Illuminate\Support\Facades\Gate;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Permission;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Translation\Models\Translation;
use Tagler\Modules\Translation\Policies\TranslationPolicy;

test('the seeder creates the translation permissions from the module permission file', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Permission::query()->where('name', 'translations.index')->value('description'))->toBe('permissions.descriptions.translations_index')
        ->and(Permission::query()->where('name', 'translations.update')->value('description'))->toBe('permissions.descriptions.translations_update');
});

test('the Admin role receives the translation permissions', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = Role::query()->where('name', config('modules.auth.admin_role_name'))->firstOrFail();

    expect($admin->hasPermissionTo('translations.index'))->toBeTrue()
        ->and($admin->hasPermissionTo('translations.update'))->toBeTrue();
});

test('the Translation model uses the translation policy', function (): void {
    expect(Gate::getPolicyFor(Translation::class))->toBeInstanceOf(TranslationPolicy::class);
});
