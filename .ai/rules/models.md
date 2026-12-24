---
paths:
  - 'src/Modules/*/Models/**'
  - 'app/Models/**'
---

# Models

## Models live in their module

Put a module's models in `src/Modules/{Module}/Models`. Only `App\Models\User` and `App\Models\Module` are in `app/Models`.

## Models have no static methods that query the database

Put database access in the module's repository.

## Attributes use the Attribute class

Add new attributes with `Illuminate\Database\Eloquent\Casts\Attribute`, not `get{Name}Attribute()`.

## Traits are named Has{Feature}

Every trait a model uses reads as `Has{Feature}`. Alias vendor traits at the import, for example `use Illuminate\Database\Eloquent\SoftDeletes as HasSoftDeletes;`. Keep vendor names in prose comments.

## Attributes are declared with PHP attributes

Use `#[Fillable([...])]`, `#[Table(name: ...)]` and `#[ObservedBy(...)]` on the class. Do not register an observer in `booted()` when the model can use `#[ObservedBy]`.

Do not register the same observer twice. For example, if a provider calls `Model::observe(...)`, remove the `#[ObservedBy]` attribute.

## Enum casts

A status or flag column uses a PHP enum, cast in `casts()`. Use the same enum in controllers, queries, requests and services. Do not compare with raw strings.

Do not cast a column to an enum when rows may hold values the enum does not list. Keep it a string and convert in the resource layer, for example for the translation `group` column.

## Translated models

A model with per-locale fields:

- uses `Tagler\Modules\Translation\Concerns\HasTranslations` (or a module concern that wraps it),
- implements `Tagler\Modules\Translation\Contracts\TranslatableContract`,
- declares `protected static array $translatableFields = [...]` and `protected static array $requiredLocaleFields = [...]` with `@var list<string>`. Do not write `translatableFields()` or `requiredLocaleFields()` methods. The trait does not declare the properties, so a model must not leave them out.

Blog models whose values show on public posts (Category, Tag, Series) use `Tagler\Modules\Blog\Concerns\HasPublicPostTranslations` instead of `HasTranslations`. It flushes `PublicPostCache` in `translationsChanged()`. Do not write that override again in a model.

## Two traits must not define the same method

If a new trait overrides a method that another trait of the model also defines (for example `translationsChanged()`), PHP fails with a trait collision. Let the new trait `use` the other trait and override the method there, as `HasPublicPostTranslations` does.

## Media collection names

Collection names come from `Tagler\Modules\Auth\Enums\MediaCollectionEnum` (`AvatarCollection`, `CoverCollection`). Do not add a `*_COLLECTION` const to a model. Keep the stored value, or attached media are lost.
