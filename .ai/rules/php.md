---
paths:
  - '**/*.php'
---

# PHP

## Imports added in separate edits

Pint removes a `use` import that has no usage when it runs. If you add the import in one edit and the code that uses it in a later edit, Pint can remove the import in between. Add the import and its first use in the same edit, or re-read the file to check the import survived.

## Braces and types

Always use curly braces for control structures. Declare return types and parameter types on every method.

## Constructor promotion

Use constructor property promotion. Do not leave an empty `__construct()` unless it is private.

## HTTP status codes

Use `Symfony\Component\HttpFoundation\Response::HTTP_*` constants, not numbers. Controllers that already import `Inertia\Response` alias it: `use Symfony\Component\HttpFoundation\Response as HttpResponse;`.

## Named arguments

Use named arguments when they make intent clear, such as calls with several parameters of the same type. Do not convert existing calls in bulk.

## Comments

Prefer PHPDoc blocks. Use inline comments only for complex logic.

## No debug output

Remove `dd()` and `dump()` calls from every file you touch before you finish.

## No new global helpers

Do not add global functions. The approved ones are `setting()` and `modules()`. Use a class method, a service, a translation or a component instead.

## Format

Run `vendor/bin/pint --dirty --format agent` on the host after editing PHP. Do not run `--test`.

## Enum first, config second, constant last

Before you write `const`, check:

1. Is the value one of a closed set (keys, names, types, statuses, header values)? Use a backed enum.
2. Can an operator want to change it (limits, lengths, patterns shared by several files, durations)? Put it in the module config, read it with `config('modules.{module}.key')`, read `env()` there, and add the env name with its default to `.env.example`.
3. Is it used in one file only? Inline the value.
4. Only a private value that fits none of these (for example a regex used by one method, such as `CountPostView::BOT_PATTERN`) stays a `const`.

When you remove a constant, grep `src`, `app`, `tests` and `resources/js` for its name and update every usage in the same change.

## HTTP headers use the Media enums

Header names and fixed header values come from `Tagler\Modules\Media\Enums`: `HttpHeaderEnum` (names), `CacheControlEnum`, `ContentDispositionEnum` and `HttpHeaderValueEnum` (`nosniff`, the sandbox CSP, `noindex, nofollow`). Array keys need `->value`. Do not write `'Cache-Control'`, `'X-Content-Type-Options'` or a raw cache policy string. Add a case to the enum when you need a new value.

## Cache keys use CacheKeyEnum

Every key passed to `Cache::` comes from `App\Enums\CacheKeyEnum`. Cache methods accept the case itself. A key with a dynamic part uses a prefix case: `CacheKeyEnum::BlogPublic->value.".{$version}.{$id}"`. Do not add a `CACHE_KEY` or `VERSION_KEY` const. Never change an existing case value, because that orphans stored entries.

## Log to the module channel

`config/logging.php` has one daily channel per module (`auth`, `blog`, `dashboard`, `media`, `meta`, `notifications`, `pages`, `settings`, `theme`, `transfer`, `translations`). Write `Log::channel('media')->error(...)`. Do not call `Log::error()` or `logger()` without a channel. A new module adds its channel to `config/logging.php`, not to the module.

## User-facing strings are translation keys

Do not write `__('Profile updated.')` (an English sentence as the key). Use a key such as `__('translations.settings.profile_updated')` that exists in `lang/az`, `lang/en` and `lang/ru`. Search the lang files for an existing key before you add one.
