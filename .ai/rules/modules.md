---
paths:
  - 'src/Modules/**'
---

# Modules

Each feature lives in its own module under `src/Modules/{Module}`. The module owns everything it needs. Current modules: `Auth`, `Blog`, `Dashboard`, `Media`, `Meta`, `Notifications`, `Pages`, `Settings`, `Theme`, `Transfer`, `Translation`.

## Layout

```
src/Modules/{Module}/
  Actions/ Adapters/ Concerns/ Console/ Controllers/Admin/ Controllers/Public/ Enums/ Events/ Exceptions/
  Factories/ Jobs/ Models/ Observers/
  Providers/ Repositories/ Requests/ Resources/ Services/ Strategies/ Support/
  config/                  module config, read with config('modules.{module}.key')
  Database/Migrations/     module migrations
  routes/settings.php      module routes
```

Create only the folders the module uses. Do not add new folders directly under `app/` or `database/` without approval. `app/Policies/` was approved for the `User` policy, which is the only policy outside a module. `app/Console/Commands`, `app/Contracts`, `app/Concerns`, `app/Repositories`, `app/Services`, `app/Http/Controllers/Admin` and `app/Http/Requests` were approved for the module activation, which belongs to no module, and for the setup screen. The Auth module also uses `Policies/`, `Support/` and `Requests/` for its authorization and access screens.

## Module migrations

Every module keeps its own migrations in `src/Modules/{Module}/Database/Migrations`. The module provider loads them, so `php artisan migrate` runs all modules' migrations together with `database/migrations`:

```php
$this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
```

Do not add a module's migration to `database/migrations`. Moving a file keeps its name, so the `migrations` table still matches it.

## Module routes

Routes live in `src/Modules/{Module}/routes/*.php`. `bootstrap/app.php` loads every module route file automatically inside the web group. Do not load module routes in a provider, or the routes register twice:

```php
web: [
    __DIR__.'/../routes/web.php',
    ...glob(__DIR__.'/../src/Modules/*/routes/*.php'),
],
```

`routes/settings.php` and `routes/web.php` keep only routes that belong to no module.

## Console commands and broadcast channels

Register these in the module provider. Do not add them to `bootstrap/app.php`. `withRouting(commands:)` and `withRouting(channels:)` take one string, not a glob.

- Commands: put the class in `src/Modules/{Module}/Console/Commands` and register it in `boot()`:
  ```php
  $this->commands([SyncFileTranslationsToDatabase::class]);
  ```
- Channels: register them in `boot()` with `Broadcast::channel(...)`. Do not create a `channels.php` file in the module:
  ```php
  Broadcast::channel('translations.{id}', fn (User $user, int $id): bool => ...);
  ```

Do not put a console or channel file in `src/Modules/{Module}/routes/`. The `bootstrap/app.php` glob loads every file in that folder as web routes.

## Models

A module's models live in `src/Modules/{Module}/Models`. Do not put them in `app/Models`. The exceptions are `App\Models\User`, which Fortify and Laravel require, and `App\Models\Module`, the stored state of the modules.

## Module config

A module declares its settings in `src/Modules/{Module}/config/{module}.php`. The provider merges the file in `register()` under the `modules.{module}` key, so the values read with `config('modules.{module}.key')`. Put `env()` defaults in the module file. Do not add module settings to `config/`:

```php
$this->mergeConfigFrom(__DIR__.'/../config/auth.php', 'modules.auth');
```

## Module activation

`App\Enums\ModuleEnum` lists every module. `ModuleEnum::alwaysOn()` is the only source for "toggleable": a module that is not in that list can be switched off. Blog and Notifications are the ones now.

Use the `modules()` helper. Pass the enum case, not a string:

```php
modules(ModuleEnum::Blog)->isEnabled(); // also isDisabled(), enable(), disable(), info()
modules()->isEnabled();                 // all toggleable modules together
```

- An always-on module is always enabled. `enable()` and `disable()` do nothing on it and return `false`.
- A module without a row in the `modules` table has the state of `ModuleEnum::isOnByDefault()`. Only Notifications is off.
- The logic is in `App\Services\ModuleService`. Commands, seeders and controllers use it or the helper. Do not write to the `Module` model directly, because the state is cached.
- `tagler:modules:sync` copies the config to the table and keeps the status. `tagler:modules:enable {module}` and `tagler:modules:disable {module}` switch a module.

A new module needs a case in `ModuleEnum`, a `config/module.php` with `title` and `description` as translation keys, and the texts in `lang/{az,en,ru}/modules.php`. If its icon is new, add it to `resources/js/components/named-icon.tsx`.

The provider, the routes and the migrations of a module that is off stay loaded. A toggleable module therefore needs these guards:

- Policies: `App\Concerns\HasModuleCheck` (see `.ai/rules/policies.md`).
- Public routes: a group with `EnsureModuleIsEnabled::class.':'.ModuleEnum::X->value`. It gives the 404 page of the theme.
- Scheduled commands and broadcast channels: a check with `modules()`.
- Settings: return the module from `SettingKeyEnum::module()`, so its fields disappear.
- Other modules that show its data: a check with `modules()` before the query.

Do not guard code that clears a cache. If not, old data shows when the module is on again. `tests/Feature/Blog/BlogModuleDisabledTest.php` is the example for the tests.

## Setup screen

`RedirectToSetup` sends every web page to `/admin/setup` while the `users` table is empty, and gives a 404 there after that. The form needs the token that `tagler:setup:token` and the container log show, because the screen is open to guests. `SetupService::complete()` saves all of it in one transaction. The screen shows each setting whose `SettingKeyEnum::tab()` is `general`, and each toggleable module, so a new one appears there without more work. Data that a new installation needs goes in `SetupService::install()`, not only in a seeder.

## Import and export of the CMS

`src/Modules/Transfer` moves the content to another server. The page and the commands `tagler:export` and `tagler:import` call the same `TransferService::run()`.

- A new content table goes in `TransferTableEnum`, after the tables that it points to. `TransferTest` fails when a table of the database is neither there nor in the list of tables that are not content.
- A new column that holds a user id goes in `TransferTableEnum::userColumn()`. A new column that holds a stored file goes in `TransferFiles`.
- A new model with translations, media or SEO data goes in `TransferImporter::contentTypes()`.
- Increase `TransferZip::FORMAT` when an older zip cannot be read any more. Different migrations are refused already.

## Large uploads

A request must stay below the 10 MB of Swoole. For a larger file, use `uploadInChunks()` in the browser, a request that extends `ChunkUploadRequest`, and `ChunkedUploadService` with its own scope. Delete the file after use. `tagler:media:clear-uploads` runs every hour and deletes the unfinished uploads of all scopes.

## Dumps of the blog import

The import dialog reads a database that runs, or a dump that the user uploads. `BlogDumpService` loads a dump into the server of the connections `october_connection` and `wordpress_connection`. After that, the import reads it as any other database.

- A dump is a program from outside. Keep `--sandbox` on the `mariadb` client, and load only with the login that is limited to the new database. Do not change the SQL with a text filter, because posts can hold the same words.
- `DumpErrors` lists the refused statements that a load accepts. Each other error stops the load.
- Call `BlogImportFiles::rememberDump()` before anything is created on the server. `cleanUp()` then drops a database without a record. Do not drop by a name pattern.
- The password of a dump goes only through `BlogDumpController::show()`. Keep it out of the run state, the logs and Telescope.
- `BlogDumpServerTest` uses the real server and is skipped where it is not reachable.

## Concerns, Contracts and bindings

- Traits go in the module's `Concerns/` folder and are named `Has{Feature}`.
- Interfaces end with `Contract` and live in a `Contracts/` folder.
- Repository and service bindings go in the module provider. Use `Tagler\Crud\Providers\ModuleServiceProvider` with `$repositories` and `$services` pairs when the module uses the crud package.

## Authorization

Roles and permissions belong to the Auth module (see `.ai/rules/auth.md`). Each module declares its permissions in its provider's `boot()` through `PermissionRegistry`, and its class-level abilities through `AbilityRegistry`. A module with model access puts its policies in `Policies/`, named `{Model}Policy`. Laravel discovers them, so do not call `Gate::policy()`.

## Module config that reads env()

When a module config key reads `env('NAME', default)`, add `NAME=default` to `.env.example` in the same change.

## Module log channel

Each module has a log channel with its own name in `config/logging.php`. See `.ai/rules/php.md`.
