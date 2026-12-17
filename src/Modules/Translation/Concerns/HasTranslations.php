<?php

namespace Tagler\Modules\Translation\Concerns;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Tagler\Modules\Translation\Models\ModelTranslation;
use Tagler\Modules\Translation\Support\LocalizedRecord;

/**
 * Backs a model with per-locale field values stored in the shared model_translations table, one row per field.
 * Readers use the loaded `translations` relation and never query on their own, so lists stay N+1-free. A locale
 * exists only when every field of `requiredLocaleFields()` has a row. There is no fallback to another locale.
 */
trait HasTranslations
{
    /**
     * The field names this model stores translations for.
     *
     * @return array<int, string>
     */
    abstract public static function translatableFields(): array;

    /**
     * The fields that mark a locale as present. Saving one of them blank removes the whole locale.
     *
     * @return array<int, string>
     */
    abstract public static function requiredLocaleFields(): array;

    /**
     * Removes the owner's rows with the owner, because model_translations has no foreign key.
     */
    public static function bootHasTranslations(): void
    {
        static::deleted(fn (Model $model) => $model->translations()->delete());
    }

    /**
     * @return MorphMany<ModelTranslation, $this>
     */
    public function translations(): MorphMany
    {
        return $this->morphMany(ModelTranslation::class, 'translatable');
    }

    /**
     * One locale of the loaded translations, or null when that locale does not exist.
     */
    public function translationFor(string $locale): ?LocalizedRecord
    {
        $values = $this->translationsMap()[$locale] ?? null;

        if ($values === null || ! $this->hasRequiredFields($values)) {
            return null;
        }

        return new LocalizedRecord($this, $locale, $values);
    }

    /**
     * The locales that exist in the loaded translations.
     *
     * @return array<int, string>
     */
    public function availableLocales(): array
    {
        return array_keys(array_filter(
            $this->translationsMap(),
            fn (array $values): bool => $this->hasRequiredFields($values),
        ));
    }

    /**
     * All loaded translations reshaped for an admin form: locale => [field => value].
     *
     * @return array<string, array<string, string>>
     */
    public function translationsMap(): array
    {
        return $this->translations
            ->groupBy('locale')
            ->map(fn ($group) => $group->pluck('value', 'field')->all())
            ->all();
    }

    /**
     * Writes the given fields of each locale. A filled field is upserted, a blank one is deleted, and a field that
     * is not given is left as it is. A blank required field removes the whole locale. Reloads `translations`,
     * logs the changed values on the owner and calls `translationsChanged()`.
     *
     * @param  array<string, array<string, mixed>>  $byLocale  locale => [field => value]
     */
    public function syncTranslations(array $byLocale): void
    {
        $before = $this->load('translations')->translationsMap();

        foreach ($byLocale as $locale => $values) {
            $this->writeLocale((string) $locale, Arr::only($values, static::translatableFields()));
        }

        $this->finishTranslationChange($before);
    }

    /**
     * Removes every field of one locale.
     */
    public function deleteLocale(string $locale): void
    {
        $before = $this->load('translations')->translationsMap();

        $this->translations()->where('locale', $locale)->delete();

        $this->finishTranslationChange($before);
    }

    /**
     * Runs after the translations change. Owners override it, for example to clear a cache.
     */
    protected function translationsChanged(): void {}

    /**
     * @param  array<string, mixed>  $values
     */
    private function writeLocale(string $locale, array $values): void
    {
        $required = Arr::only($values, static::requiredLocaleFields());

        if (array_filter($required, fn (mixed $value): bool => ! filled($value)) !== []) {
            $this->translations()->where('locale', $locale)->delete();

            return;
        }

        $filled = array_filter(array_map($this->translationValue(...), $values), fn (?string $value): bool => filled($value));
        $blank = array_keys(array_diff_key($values, $filled));

        if ($filled !== []) {
            $this->translations()->getRelated()->newQuery()->upsert(
                array_map(fn (string $field, string $value): array => [
                    'translatable_type' => $this->getMorphClass(),
                    'translatable_id' => $this->getKey(),
                    'locale' => $locale,
                    'field' => $field,
                    'value' => $value,
                ], array_keys($filled), $filled),
                ['translatable_type', 'translatable_id', 'locale', 'field'],
                ['value', 'updated_at'],
            );
        }

        if ($blank !== []) {
            $this->translations()->where('locale', $locale)->whereIn('field', $blank)->delete();
        }
    }

    private function translationValue(mixed $value): ?string
    {
        return $value instanceof BackedEnum ? (string) $value->value : ($value === null ? null : (string) $value);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function hasRequiredFields(array $values): bool
    {
        foreach (static::requiredLocaleFields() as $field) {
            if (! filled($values[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, array<string, string>>  $before
     */
    private function finishTranslationChange(array $before): void
    {
        $old = Arr::dot($before, 'translations.');
        $new = Arr::dot($this->load('translations')->translationsMap(), 'translations.');

        $changed = array_keys(array_diff_assoc($old, $new) + array_diff_assoc($new, $old));

        if ($changed === []) {
            return;
        }

        activity()
            ->performedOn($this)
            ->event('updated')
            ->withProperties([
                'attributes' => array_map(fn (string $key): ?string => $new[$key] ?? null, array_combine($changed, $changed)),
                'old' => array_map(fn (string $key): ?string => $old[$key] ?? null, array_combine($changed, $changed)),
            ])
            ->log('updated');

        $this->translationsChanged();
    }
}
