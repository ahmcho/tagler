<?php

namespace Tagler\Modules\Translation\Services\Contracts;

use Tagler\Crud\Services\Contracts\BaseCrudServiceContract;

interface TranslationServiceContract extends BaseCrudServiceContract
{
    /**
     * Per-locale value map for one group+key pair. Locales without a row are null.
     *
     * @return array<string, string|null>
     */
    public function getTranslationsForKey(string $group, string $key): array;

    /**
     * @param  array<string, string|null>  $valuesByLocale
     */
    public function saveTranslationsForKey(string $group, string $key, array $valuesByLocale): void;

    /**
     * @return array<int, string>
     */
    public function getDistinctTables(string $lang): array;

    /**
     * Resets every locale of each selected group + key to its lang-file value.
     * Pairs with no file value in any locale are skipped.
     *
     * @param  array<int, int>  $ids
     * @return array{reset: int, skipped: int}
     */
    public function resetToFileDefaults(array $ids): array;
}
