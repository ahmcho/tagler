---
paths:
  - 'src/Modules/*/Policies/**'
  - 'app/Policies/**'
---

# Policies

## Return Response::allow() or Response::deny() with a translated message

Policy methods return `Illuminate\Auth\Access\Response`. Use the `check()` helper from `Tagler\Modules\Auth\Concerns\HasTranslatedDenialResponse`. It returns `Response::allow()`, or `Response::deny()` with `translations.common.forbidden`. Do not return a bare `$user->can(...)` result from a policy.

The trait lives in the Auth module. Other modules import it from there. Do not copy it.

## Policies of a toggleable module check the module first

Each policy of a module that can be switched off uses `App\Concerns\HasModuleCheck` and returns its module:

```php
use HasModuleCheck, HasTranslatedDenialResponse;

protected function module(): ModuleEnum
{
    return ModuleEnum::Blog;
}
```

The trait adds `before()`, which denies every ability with `modules.disabled` while the module is off. Always ask the policy (`$user->can('viewAny', Post::class)`). A direct permission check (`$user->can('blog.index')`) does not run `before()`.

The 403 page shows the message of the policy denial.
