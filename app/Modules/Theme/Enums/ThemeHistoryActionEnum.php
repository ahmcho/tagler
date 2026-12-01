<?php

namespace App\Modules\Theme\Enums;

enum ThemeHistoryActionEnum: string
{
    case Installed = 'installed';
    case Updated = 'updated';
    case Activated = 'activated';
    case SettingsUpdated = 'settings_updated';
}
