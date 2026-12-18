---
paths:
    - '**'
---

# General

## The app runs in Docker; run DB-touching commands in the container

The app container is `tagler-cms-app`. The database host `tagler-cms-postgres` only resolves inside Docker. Run artisan, tests and tinker in the container:

`docker exec tagler-cms-app php artisan ...`

Host `php artisan` works only for commands that do not touch the database (for example `make:*`, `route:list`, `wayfinder:generate`, `pint`).

## Never run a rollback or migrate against the dev database without approval

Do not run `migrate:rollback`, `migrate:fresh` or `migrate` against `tagler_cms` on your own. A `migrate:rollback --step=N` removes the most recent batches in migration order. It can drop tables and columns (this happened once: the `translations` table and the `users` two-factor columns were dropped, then restored by re-running the same migrations).

To test a migration on data:

1. Copy the dev schema to a scratch database (`pg_dump tagler_cms | psql` into a new database).
2. Pass the database name inline: `docker exec -e DB_DATABASE=<scratch> tagler-cms-app php artisan migrate`.
3. Roll back with `--path=<migration file>`, never with `--step`.
4. Drop the scratch database when done.

Ask the user before running pending migrations on `tagler_cms`.

## Files created by the container belong to root

The app container writes as root into the mounted project. Files such as `resources/js/actions/**`, `resources/js/routes/**` and `public/build/**` can then be unwritable from the host (`EACCES`). Regenerate these from the container instead of the host, for example `docker exec tagler-cms-app php artisan wayfinder:generate --with-form --no-interaction`, or `docker exec tagler-cms-app npm run build`.

## Editing lang files needs a cache clear

Translations are cached forever by `CachingTranslationLoader`. After editing a `lang/{locale}/*.php` file, run `docker exec tagler-cms-app php artisan cache:clear`, or the change does not show.

## Keep changes small

Match the surrounding code style. Do not refactor unrelated files. Do not add documentation files unless the user asks for them.

## Git guidelines

Give each commit one prefix: `[FEATURE]` for a new feature, `[FIX]` for a bug fix, `[REFACTOR]` for a refactor, optimization or cleanup, and `[CHORE]` for tooling or dependency work. Make atomic commits: one logical change per commit. 
Stage explicit paths (or use `git add -p`). Check `git diff --staged` before each commit.

## Docker: vendor/ and node_modules/ are named volumes, not the bind mount

`docker-compose.yml` mounts the repo at `/var/www/app`, but `vendor/` and `node_modules/` are separate named volumes. Running `composer install` or `npm install` on the host does not change the running `tagler-cms-app` container. After a host-side change, run the install in the container as well: `docker exec tagler-cms-app composer install` and `docker exec tagler-cms-app npm install`.

## Ask before destructive or credential-changing actions

Ask the user before you:

- reset a user's password (ask for the credentials instead),
- drop data or delete code that looks unused (some code is kept on purpose), and list the planned deletions for approval first,
- change queue or worker configuration,
- remove Docker volumes,
- run a seeder or an import against a database that holds real data.

## Boost guideline overrides go in `.ai/guidelines/`

`boost.json` enables guidelines, and Boost reads `.ai/guidelines/`. To change a built-in Boost guideline, copy its source from `vendor/laravel/boost/.ai/` to the same relative path under `.ai/guidelines/`, keep the `.blade.php` extension, and edit the copy. Do not hand-edit the Boost block in `CLAUDE.md`, because `boost:update` rebuilds it. Run `boost:update` only with the user's approval, then run `git diff CLAUDE.md .ai boost.json` to check the result.

# Methods

In any file - controller, form request, service, repository, class and etc. the order of the methods by their visibility should be as follows - public methods, protected methods, private methods.

Why this order?

- Public methods first: These define the class's public API. Someone reading the class should understand what it can do without digging into implementation details.
- Protected methods second: These expose behavior to child classes. They are part of the inheritance contract.
- Private methods last: These are internal implementation details. Readers generally need them only when investigating how something works.

# Refactoring checklist

A refactor issue lists files, but the rule behind each item applies to the whole codebase. Before you call a refactor done:

1. For every pattern the issue names, grep `src`, `app`, `tests` and `resources/js` and fix every match, not only the files the issue lists. Typical greps: `request->user()`, `Auth::`, `validated('`, `::query()` in `Controllers/` and `Concerns/`, `const `, `Log::error(`, `'Cache-Control'`, `abort(4`, `Gate::authorize`.
2. If you cannot fix a match in this change, list it in the final report as "not done".
3. Update every `.ai/rules` file whose text the refactor makes wrong (for example a rule that still says "Controllers call `Gate::authorize`").
4. Run `vendor/bin/pint --dirty --format agent` and `vendor/bin/phpstan analyse`. PHPStan must stay at 0 errors. Do not add ignores or widen types to pass it.
5. Regenerate generated files that depend on the change: Wayfinder (`--with-form`), TypeScript enums (`typescript:transform`). Fix file owners after.
6. Run the affected test folders, then ask before the full suite.

# Delegated edits

When you give edits to a sub-agent, give it a disjoint file list, the exact rule it must follow, and forbid git, docker, artisan and tests. Read its whole diff before you accept it. A sub-agent does not read `.ai/rules` unless you tell it to, so paste the rules that apply.
