---
paths:
  - 'app/**'
  - 'src/**'
---

# Backed enums

## Naming

Every enum class name ends with `Enum`, in every module, for example `PageStatusEnum` or `MediaVisibilityEnum`. The suffix makes enums easy to spot when you scan the code.

## Pass the enum case to queries

Laravel converts a backed enum to its value in query bindings. Pass the case itself to `where`, `whereIn`, `orWhere` and similar methods:

```php
->whereIn('status', [PageStatusEnum::Published, PageStatusEnum::Scheduled])
```

Do not write `->value` in those calls. The conversion happens in `Query\Builder::castBinding()`, which calls `enum_value()`.

## Use ->value only for plain strings

Call `->value` only where PHP needs a string, for example:

- validation rule strings, such as `'required_if:status,'.PageStatusEnum::Scheduled->value`
- string concatenation or interpolation
- arrays that are compared with plain strings

## Check before you change

If you are not sure whether a context converts enums, read the framework source in `vendor/laravel/framework` before you add or remove `->value`.

## Where an enum lives

- An enum that one module owns goes in `src/Modules/{Module}/Enums/`.
- An enum that is shared by the whole application and belongs to no module (for example `CacheKeyEnum`, `ModuleEnum` and `ModelStatusEnum`) goes in `app/Enums/`.

## Regenerate the TypeScript enums

Module enums and the enums in `app/Enums` are exported to `resources/js/types/generated/index.ts`, and `tests/Unit/GeneratedTypeScriptTest.php` checks that every case is there. After you add or change an enum, run `docker exec tagler-cms-app php artisan typescript:transform`, fix the file owner (see `CLAUDE.md`), and commit the generated file with the enum.
