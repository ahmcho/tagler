<?php

namespace Tagler\Modules\Translation\Concerns;

use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Translation\Contracts\TranslatableContract;

/**
 * Builds the locale data that admin forms of translated models need.
 */
trait HasLocalization
{
    /**
     * The supported locales for a locale picker.
     *
     * @return list<array{code: string, name: string, country: string|null}>
     */
    protected function localeOptions(): array
    {
        return array_map(
            fn (LocaleEnum $locale): array => [
                'code' => $locale->value,
                'name' => $locale->label(),
                'country' => config("modules.pages.locale_countries.{$locale->value}"),
            ],
            LocaleEnum::cases(),
        );
    }

    /**
     * The given translated fields of every supported locale, blank where the model has no value. A null model gives
     * blank fields, for a create form.
     *
     * @param  TranslatableContract|null  $model  a model with `translations` loaded
     * @param  list<string>  $fields
     * @return array<string, array<string, string>>
     */
    protected function translationValues(?TranslatableContract $model, array $fields): array
    {
        return collect(LocaleEnum::codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => collect($fields)
                ->mapWithKeys(fn (string $field): array => [$field => $model?->translationFor($locale)->values[$field] ?? ''])
                ->all()])
            ->all();
    }
}
