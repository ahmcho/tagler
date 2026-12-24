import { router, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    Languages,
    Palette,
    ShieldCheck,
    SlidersHorizontal,
    UserRound,
} from 'lucide-react';
import type { PropsWithChildren } from 'react';
import SettingController from '@/actions/Tagler/Modules/Settings/Controllers/Admin/SettingController';
import {
    TabContent,
    TabList,
    TabRoot,
    TabTrigger,
} from '@/components/tailgrids/core/tabs';
import { useAbility } from '@/hooks/use-ability';
import { useTranslations } from '@/hooks/use-translations';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { index as transferIndex } from '@/routes/transfer';
import { index as translationsIndex } from '@/routes/translations';

/** A function, because the URLs follow the backend path of the current page. */
const settingsNavigationItems = () => [
    {
        value: 'profile',
        title: 'settings.profile_title',
        href: edit().url,
        icon: UserRound,
        permission: null,
    },
    {
        value: 'security',
        title: 'settings.security_title',
        href: editSecurity().url,
        icon: ShieldCheck,
        permission: null,
    },
    {
        value: 'application',
        title: 'settings.app_settings_title',
        href: SettingController.index.url(),
        icon: SlidersHorizontal,
        permission: 'settings.index',
    },
    {
        value: 'appearance',
        title: 'settings.appearance_title',
        href: editAppearance().url,
        icon: Palette,
        permission: null,
    },
    {
        value: 'translations',
        title: 'translations.title',
        href: translationsIndex.url(),
        icon: Languages,
        permission: 'translations.index',
    },
    {
        value: 'transfer',
        title: 'transfer.title',
        href: transferIndex.url(),
        icon: ArrowLeftRight,
        permission: 'transfer.index',
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { url } = usePage();
    const can = useAbility();
    const t = useTranslations();
    const currentPath = url.split('?')[0];

    const navigationItems = settingsNavigationItems().filter(
        (item) => item.permission === null || can(item.permission),
    );
    const activeItem =
        navigationItems.find((item) => item.href === currentPath) ??
        navigationItems.find((item) =>
            currentPath.startsWith(`${item.href}/`),
        ) ??
        navigationItems[0];

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-3xl font-semibold text-gray-800 dark:text-white/90">
                    {t('settings.title')}
                </h1>
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    {t('settings.description')}
                </p>
            </div>

            <TabRoot
                key={activeItem.href}
                direction="horizontal"
                defaultValue={activeItem.value}
                className="gap-10 border-0 p-0"
            >
                <TabList>
                    {navigationItems.map((item) => (
                        <TabTrigger
                            key={item.value}
                            value={item.value}
                            icon={<item.icon />}
                            onClick={() => router.visit(item.href)}
                        >
                            {t(item.title)}
                        </TabTrigger>
                    ))}
                </TabList>

                <TabContent value={activeItem.value} className="min-w-0 flex-1">
                    {children}
                </TabContent>
            </TabRoot>
        </div>
    );
}
