import { Head } from '@inertiajs/react';
import { Monitor, Moon, Settings, Sun } from 'lucide-react';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { useAppearance } from '@/hooks/use-appearance';
import type { Appearance } from '@/hooks/use-appearance';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { edit as editAppearance } from '@/routes/appearance';

const appearanceOptions: {
    value: Appearance;
    label: string;
    icon: typeof Sun;
}[] = [
    { value: 'light', label: 'settings.appearance_light', icon: Sun },
    { value: 'dark', label: 'settings.appearance_dark', icon: Moon },
    { value: 'system', label: 'settings.appearance_system', icon: Monitor },
];

export default function Appearance() {
    const { appearance, updateAppearance } = useAppearance();
    const t = useTranslations();

    return (
        <>
            <Head title={t('settings.appearance_settings')} />

            <Card>
                <CardHeader>
                    <CardTitle>{t('settings.appearance_settings')}</CardTitle>
                    <CardDescription>
                        {t('settings.appearance_settings_description')}
                    </CardDescription>
                </CardHeader>
                <CardContent className="flex flex-wrap gap-3 pb-5">
                    {appearanceOptions.map(({ value, label, icon: Icon }) => (
                        <Button
                            key={value}
                            appearance={
                                appearance === value ? 'fill' : 'outline'
                            }
                            onPress={() => updateAppearance(value)}
                        >
                            <Icon size={18} />
                            {t(label)}
                        </Button>
                    ))}
                </CardContent>
            </Card>
        </>
    );
}

Appearance.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'settings.appearance_settings'),
            href: editAppearance().url,
            icon: <Settings />,
        },
    ],
});
