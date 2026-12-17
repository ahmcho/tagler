<?php

namespace Tagler\Modules\Theme\Enums;

/**
 * The events a theme writes to the activity log. `Installed` and `Updated` come only from the old theme history.
 */
enum ThemeAuditEventEnum: string
{
    case Imported = 'imported';
    case Activated = 'activated';
    case SettingsUpdated = 'settings_updated';
    case DetailsUpdated = 'details_updated';
    case Saved = 'saved';
    case Deleted = 'deleted';
    case Restored = 'restored';
    case Renamed = 'renamed';
    case Duplicated = 'duplicated';
    case Installed = 'installed';
    case Updated = 'updated';

    public function label(): string
    {
        return __('theme.history.'.$this->value);
    }
}
