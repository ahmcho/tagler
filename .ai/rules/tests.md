---
paths:
  - 'tests/**'
---

# Tests

## Pest

Create tests with `php artisan make:test --pest {Name}`. Pass `--unit` for a unit test. Most tests are feature tests. Pest's `tests/Pest.php` extends `TestCase` and `RefreshDatabase` only for `tests/Feature`.

## Run tests in the container

`docker exec tagler-cms-app php artisan test --compact <files>`, or add `--filter=<name>`. The test database is `tagler_test` on PostgreSQL.

## The setup middleware is off

`Tests\TestCase` turns `RedirectToSetup` off, because most tests start without a user. A test of the setup screen calls `$this->withMiddleware(RedirectToSetup::class)`.

## Factories

Use model factories. Check for custom states before you set up a model by hand.

## Every change needs a test

Add or update a test for each behaviour change, then run the affected tests.

## Do not delete or skip tests

Do not delete, skip or mark a test incomplete without approval. When a test fails, say whether the test is outdated or the code is wrong before you change either.

## Migration tests

When you change a migration, test it on a scratch database with data. See `.ai/rules/general.md`.

## Run the full suite before closing a risky issue

Run the full suite before you close an issue that changed permissions, policies or shared services. Otherwise run only the affected files.

Always ask the user before you run the full suite, even when this rule says it is needed. Running `tests/Feature` without a path list is a full run too.

## Clean up root-owned test storage

Tests run as root in the container. A test that calls `Storage::fake()` can create `storage/framework/testing` as root on the host mount, which blocks host tools that scan the tree. After such a run, run `docker exec tagler-cms-app chown -R 1000:1000 /var/www/app/storage/framework/testing`.

## When a test fails after a refactor

First say in the reply whether the test is outdated (it checks the old API or old stored value) or the code is wrong. Only then change the test. Change the expected value to the new one; do not delete the assertion.
