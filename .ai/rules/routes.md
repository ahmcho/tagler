---
paths:
  - 'routes/**'
  - 'src/Modules/*/routes/**'
  - 'src/Modules/*/Controllers/**'
---

# Routes

## Module routes stay in the module

A module's routes go in `src/Modules/{Module}/routes/settings.php`. `bootstrap/app.php` loads every `src/Modules/*/routes/*.php` file in the web group. Do not load them in a provider. Do not put console or channel files there either. Register commands and `Broadcast::channel` in the module provider. See `.ai/rules/modules.md`.

## Named routes

Use named routes and `route()`. Name new routes `{resource}.{action}`, for example `translations.index`.

## Everything is under /admin

The CMS admin owns every module. Each module route group starts with the prefix on the group itself:

```php
Route::prefix('admin')->middleware(['auth', 'verified'])->group(function () {
    // module routes
});
```

Do not add the prefix in `bootstrap/app.php`. That glob loads every module file into one group, and the public page routes (Pages module) must stay at the root. Fortify uses `admin` through `config/fortify.php` (`prefix`, `home`). Only the public site stays outside `/admin`.

## The backend URL is a setting

Always write `/admin` in route files, `config/fortify.php` and tests. The `backend_path` setting replaces that segment for the browser:

- `BackendRouter` (bound in `bootstrap/app.php`) matches a request on the backend path to the `/admin` routes.
- `URL::formatPathUsing` changes `/admin/...` in each generated URL, so `route()` and `url()` return the real address.
- `BackendPath::matches($request)` tells if a request is an admin request. Do not use `$request->is('admin/*')`.
- A redirect after a change of the setting uses `Inertia::location()`, because the open page still has the old URLs.
- In a test, `$this->get('/admin/x')` also goes through `url()`. Pass an absolute URL to test the old address.

## Admin pages

Admin pages that edit shared data use `password.confirm` in the middleware group, as in `src/Modules/Translation/routes/settings.php`.

## Check the routes

`php artisan route:list --name=<prefix>` on the host is safe. It does not touch the database.

## The HTTP verb must match what the frontend sends

An Inertia `router.put()` needs a `Route::put()`. A `Route::patch()` answers 405 Method Not Allowed. Nothing checks the verb at build time, so open the page in the browser after you add the route.
