<?php

namespace Tagler\Modules\Pages\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Carbon;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * The schedule check that page and post requests share.
 */
trait HasPublishSchedule
{
    /**
     * Scheduled content needs its publish date and time combined into a moment after now. Both are in the timezone
     * chosen in the settings. Skipped when either part is malformed, because the field rules already report that.
     */
    private function checkPublishInFuture(Validator $validator, string $message): void
    {
        if ($validator->errors()->hasAny(['publish_date', 'publish_time'])) {
            return;
        }

        $publishAt = Carbon::createFromFormat('!Y-m-d H:i', $this->input('publish_date').' '.$this->input('publish_time'), LocalDateFormatter::timezone());

        if ($publishAt === null || $publishAt->lessThanOrEqualTo(LocalDateFormatter::now())) {
            $validator->errors()->add('publish_time', $message);
        }
    }
}
