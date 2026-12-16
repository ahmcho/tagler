<?php

use App\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;

test('the seeder creates the theme permissions and gives them to the Admin role', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $names = ['themes.layouts', 'themes.partials', 'themes.templates', 'themes.content', 'themes.assets', 'themes.import', 'themes.export', 'themes.duplicate'];
    $admin = Role::query()->where('name', config('modules.auth.admin_role_name'))->firstOrFail();

    expect(Permission::query()->whereIn('name', $names)->count())->toBe(count($names))
        ->and(Permission::query()->where('name', 'themes.partials')->value('description'))->toBe('Edit and delete theme partials')
        ->and($admin->getAllPermissions()->pluck('name')->intersect($names)->count())->toBe(count($names));
});
