<?php

namespace Tagler\Modules\Theme\Support;

use Tagler\Modules\Theme\Enums\ThemeAuditEventEnum;
use Tagler\Modules\Theme\Models\Theme;

/**
 * Writes theme changes to the activity log. The theme is always the subject, so one query lists a theme's history,
 * including the changes to its sources.
 */
final class ThemeAudit
{
    public const string LOG_NAME = 'themes';

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(Theme $theme, ThemeAuditEventEnum $event, ?int $userId, array $properties = []): void
    {
        activity(self::LOG_NAME)
            ->performedOn($theme)
            ->causedBy($userId)
            ->event($event->value)
            ->withProperties(['version' => $theme->version, ...$properties])
            ->log($event->value);
    }
}
