<?php

namespace App\Enums;

/**
 * Every module of the application. The case name is the folder in `src/Modules`, and the value is the key in
 * `config('modules.{value}')`.
 */
enum ModuleEnum: string
{
    case Auth = 'auth';
    case Blog = 'blog';
    case Dashboard = 'dashboard';
    case Media = 'media';
    case Meta = 'meta';
    case Notifications = 'notifications';
    case Pages = 'pages';
    case Settings = 'settings';
    case Theme = 'theme';
    case Transfer = 'transfer';
    case Translation = 'translation';

    /**
     * The core modules, which nobody can switch off. This list is the only source for "toggleable".
     *
     * @return list<self>
     */
    public static function alwaysOn(): array
    {
        return [
            self::Auth,
            self::Dashboard,
            self::Media,
            self::Meta,
            self::Pages,
            self::Settings,
            self::Theme,
            self::Transfer,
            self::Translation,
        ];
    }

    /**
     * @return list<self>
     */
    public static function toggleable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $module): bool => $module->isToggleable()));
    }

    public function isToggleable(): bool
    {
        return ! in_array($this, self::alwaysOn(), true);
    }

    /**
     * The state of a toggleable module that nobody switched yet. Notifications needs mail settings and push keys, and
     * it adds a form to the public site, so an admin switches it on.
     */
    public function isOnByDefault(): bool
    {
        return $this !== self::Notifications;
    }

    /**
     * The lucide icon name. The frontend draws it with `NamedIcon`.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Auth => 'shield-check',
            self::Blog => 'newspaper',
            self::Dashboard => 'layout-grid',
            self::Media => 'images',
            self::Meta => 'search',
            self::Notifications => 'bell',
            self::Pages => 'file-text',
            self::Settings => 'settings',
            self::Theme => 'palette',
            self::Transfer => 'arrow-left-right',
            self::Translation => 'languages',
        };
    }
}
