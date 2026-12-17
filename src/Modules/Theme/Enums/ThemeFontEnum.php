<?php

namespace Tagler\Modules\Theme\Enums;

/**
 * The fonts a theme can offer in its settings. The CMS owns the list, so every theme uses the same keys, and the
 * React settings page reads the same enum through the generated types. The CSS stack stays on the server.
 */
enum ThemeFontEnum: string
{
    case System = 'system';
    case Serif = 'serif';
    case Mono = 'mono';

    public function cssValue(): string
    {
        return match ($this) {
            self::System => 'system-ui, sans-serif',
            self::Serif => 'Georgia, serif',
            self::Mono => 'ui-monospace, monospace',
        };
    }

    public function label(): string
    {
        return __('theme.fonts.'.$this->value);
    }
}
