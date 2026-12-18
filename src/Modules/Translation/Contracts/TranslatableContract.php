<?php

namespace Tagler\Modules\Translation\Contracts;

use Tagler\Modules\Translation\Support\LocalizedRecord;

/**
 * A model with per-locale field values. `HasTranslations` implements it.
 */
interface TranslatableContract
{
    /**
     * One locale of the loaded translations, or null when that locale does not exist.
     */
    public function translationFor(string $locale): ?LocalizedRecord;
}
