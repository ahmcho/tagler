<?php

namespace Tagler\Modules\Settings\Concerns;

use DateTimeInterface;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

trait HasLocalDates
{
    /**
     * Only array and JSON output uses this method. Stored values are not changed.
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return LocalDateFormatter::dateTime($date);
    }
}
