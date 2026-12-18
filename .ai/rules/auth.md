---
paths:
  - 'src/Modules/Auth/**'
  - 'app/Models/User.php'
  - 'config/permission.php'
  - 'config/activitylog.php'
  - 'config/database.php'
  - 'database/seeders/**'
---

# Auth, roles and permissions

## Spatie laravel-permission

Roles and permissions use `spatie/laravel-permission` (v8, guard `web`). `App\Models\User` uses the `HasRoles` trait. Do not write your own role tables.

`Tagler\Modules\Auth\Models\Role` and `Tagler\Modules\Auth\Models\Permission` extend the Spatie models. `config/permission.php` points at them.

## Migrations

The package tables come from `src/Modules/Auth/Database/Migrations/2026_11_05_000000_create_permission_tables.php`. Do not edit that file. Add a new migration for a schema change. The `description` column on `permissions` comes from `2026_11_16_100000_add_description_to_permissions_table.php`.

`config/permission.php` is the package config, copied from the vendor package. Only the model entries differ.

## Permissions come from the modules

Each module lists its permissions in its provider's `boot()`, through `Tagler\Modules\Auth\Support\PermissionRegistry`:

```php
app(PermissionRegistry::class)->register([
    ['name' => 'translations.index', 'description' => 'permissions.descriptions.translations_index'],
]);
```

The description is a translation key. See `.ai/rules/translations.md` "Permission descriptions".

`RolesAndPermissionsSeeder` reads the registry. It creates each permission with its description, gives Admin every permission, and gives User none. The seeder is idempotent.

Set `ADMIN_EMAIL` in `.env` to give the Admin role to that user when the seeder runs.

## Authorization uses policies

Policies are discovered, not registered. A model's policy is named `{Model}Policy` and lives in the `Policies` folder of the model's module, for example `Tagler\Modules\Media\Policies\MediaPolicy` for `Tagler\Modules\Media\Models\Media`. Do not call `Gate::policy()`. `App\Models\User` is the exception: its policy is `App\Policies\UserPolicy`, which Laravel also discovers. `tests/Feature/Auth/PolicyDiscoveryTest.php` checks each model.

- A policy method checks the permission with `holdsPermission()` from `HasPermissionCheck`. That method uses `getAllPermissions()->contains('name', ...)`, so a missing permission returns false and does not throw.
- A denial returns the translated `translations.common.forbidden` message (`HasTranslatedDenialResponse`).
- Controllers authorize with `$this->authorizeResource(Model::class, 'parameter')` and the resource map (see `.ai/rules/controllers.md`). The only manual `Gate::authorize()` is in `ActivityLogController`, because its MongoDB model has no route-model binding.

## The `can` prop

`HandleInertiaRequests` shares `can`. It is built from `AbilityRegistry`. Each module adds its class-level abilities in `boot()`:

```php
app(AbilityRegistry::class)->register([
    'roles.store' => [Role::class, 'create'],
    'translations.index' => 'translations.index', // a Gate ability name
]);
```

The frontend reads it with `useAbility()` from `resources/js/hooks/use-ability.ts`. Row-level rules (for example, the Admin role cannot be deleted) come from the resource's `can` object, which calls the policy.

## Last Admin rule

The system keeps at least one user with the Admin role. These paths enforce it:

- `UserPolicy::delete()` denies deleting the last Admin.
- `UserRequest` rejects an update that removes the Admin role from the last Admin.
- `ProfileController::destroy()` refuses to delete the last Admin's own account.

The `LastAdminGuard` support class holds the check.

The Admin role cannot be edited or deleted (`RolePolicy`).

## Activity log lives in MongoDB

`spatie/laravel-activitylog` writes to MongoDB. The connection is `mongodb` (`config/database.php`, `ACTIVITY_LOGGER_DB_CONNECTION`). The model is `Tagler\Modules\Auth\Models\ActivityLog`, which extends Spatie's `Activity` and uses `MongoDB\Laravel\Eloquent\DocumentModel`. Do not publish Spatie's SQL `activity_log` migration.

Log entries are read by `ActivityLogRepository`, which queries MongoDB directly. Do not join them to SQL tables.

Tests clear the `activity_log` collection in `Tests\TestCase::setUp()`. The test run uses the Mongo database `tagler_test` (`phpunit.xml`), not the dev database.

## Adding a permission

1. Add the name and description to the module's provider in `registerPermissions()` (or the equivalent in `boot()`).
2. Add the name to the policy method that checks it.
3. Add the class-level ability to `AbilityRegistry` if the UI needs one.
4. Run the seeder. Ask the user before running it on `tagler_cms`.
5. Add a test for the allowed case and the denied case.

## Dev database

Seeding and migrations write to the database. Do not run them against `tagler_cms` without the user's approval. The test suite seeds `tagler_test` through `RefreshDatabase`.
