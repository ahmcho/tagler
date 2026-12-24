import { Head, router, useForm } from '@inertiajs/react';
import { Save, Settings, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import ModuleController from '@/actions/App/Http/Controllers/Admin/ModuleController';
import SettingController from '@/actions/Tagler/Modules/Settings/Controllers/Admin/SettingController';
import { ModuleCards } from '@/components/module-cards';
import type { ModuleInfo } from '@/components/module-cards';
import { NamedIcon } from '@/components/named-icon';
import { ResourceConfirmDialog } from '@/components/resource/resource-confirm-dialog';
import type { PendingConfirm } from '@/components/resource/resource-confirm-dialog';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardFooter,
} from '@/components/tailgrids/core/card';
import { FieldGroup } from '@/components/tailgrids/core/field';
import {
    TabContent,
    TabList,
    TabRoot,
    TabTrigger,
} from '@/components/tailgrids/core/tabs';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { SettingFieldControl } from '@/modules/settings/components/setting-field';
import type {
    SettingField,
    SettingValue,
} from '@/modules/settings/components/setting-field';
import { SettingInputEnum } from '@/types/generated';

type SettingTab = {
    value: string;
    label: string;
    icon: string;
};

type SettingFormData = {
    settings: Record<string, SettingValue>;
};

type Props = {
    tabs: SettingTab[];
    fields: SettingField[];
    modules: ModuleInfo[];
};

/** This tab is not a group of settings: a switch saves at once, so it has no Save button. */
const MODULES_TAB = 'modules';

const toFormValues = (fields: SettingField[]): Record<string, SettingValue> =>
    Object.fromEntries(
        fields.map((field) => [
            field.key,
            field.input === SettingInputEnum.File
                ? null
                : String(field.value ?? ''),
        ]),
    );

export default function Application({ tabs, fields, modules }: Props) {
    const t = useTranslations();
    const form = useForm<SettingFormData>({
        settings: toFormValues(fields),
    });

    const [activeTab, setActiveTab] = useState(tabs[0]?.value ?? '');
    const [pendingTab, setPendingTab] = useState<PendingConfirm | null>(null);

    const updateSetting = (key: string, value: SettingValue) => {
        form.setData('settings', { ...form.data.settings, [key]: value });
    };

    const requestTab = (nextTab: string) => {
        if (nextTab === activeTab) {
            return;
        }

        if (!form.isDirty) {
            setActiveTab(nextTab);

            return;
        }

        setPendingTab({
            title: t('settings.unsaved_title'),
            description: t('settings.unsaved_description'),
            confirmLabel: t('settings.discard_changes'),
            icon: <TriangleAlert />,
            tone: 'danger',
            run: ({ onFinish }) => {
                form.reset();
                setActiveTab(nextTab);
                onFinish();
            },
        });
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (activeTab === MODULES_TAB) {
            return;
        }

        form.put(SettingController.update.url(), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                const savedSettings = Object.fromEntries(
                    Object.entries(form.data.settings).map(([key, value]) => [
                        key,
                        value instanceof File ? null : value,
                    ]),
                );

                form.setData('settings', savedSettings);
                form.setDefaults('settings', savedSettings);
            },
        });
    };

    const toggleModule = (module: ModuleInfo, enabled: boolean) => {
        router
            .optimistic<Props>((props) => ({
                modules: props.modules.map((item) =>
                    item.name === module.name
                        ? { ...item, is_enabled: enabled }
                        : item,
                ),
            }))
            .patch(
                ModuleController.update.url(module.name),
                { enabled },
                {
                    preserveScroll: true,
                    // A module adds or removes its own settings, so the form must follow the new fields.
                    onSuccess: (page) => {
                        const settings = toFormValues(
                            (page.props as unknown as Props).fields,
                        );

                        form.setData('settings', settings);
                        form.setDefaults('settings', settings);
                    },
                },
            );
    };

    const resetFile = (key: string) => {
        router.delete(SettingController.resetFile.url(key), {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={t('settings.app_settings_title')} />

            <form noValidate onSubmit={submit}>
                <Card className="md:min-w-0">
                    <TabRoot
                        defaultValue={tabs[0]?.value ?? ''}
                        value={activeTab}
                        onValueChange={requestTab}
                        className="border-0 p-0"
                    >
                        <TabList className="bg-transparent!">
                            {tabs.map((tab) => (
                                <TabTrigger
                                    key={tab.value}
                                    value={tab.value}
                                    icon={<NamedIcon name={tab.icon} />}
                                >
                                    {tab.label}
                                </TabTrigger>
                            ))}
                            <TabTrigger
                                value={MODULES_TAB}
                                icon={<NamedIcon name="puzzle" />}
                            >
                                {t('settings.groups.modules.title')}
                            </TabTrigger>
                        </TabList>

                        {tabs.map((tab) => (
                            <TabContent key={tab.value} value={tab.value}>
                                <CardContent className="pt-5">
                                    <FieldGroup>
                                        {fields
                                            .filter(
                                                (field) =>
                                                    field.tab === tab.value,
                                            )
                                            .map((field) => (
                                                <SettingFieldControl
                                                    key={field.key}
                                                    field={field}
                                                    value={
                                                        form.data.settings[
                                                            field.key
                                                        ] ?? null
                                                    }
                                                    error={
                                                        form.errors[
                                                            `settings.${field.key}`
                                                        ]
                                                    }
                                                    onChange={(value) =>
                                                        updateSetting(
                                                            field.key,
                                                            value,
                                                        )
                                                    }
                                                    onReset={() =>
                                                        resetFile(field.key)
                                                    }
                                                />
                                            ))}
                                    </FieldGroup>
                                </CardContent>
                            </TabContent>
                        ))}

                        <TabContent value={MODULES_TAB}>
                            <CardContent className="py-5">
                                <ModuleCards
                                    modules={modules}
                                    onToggle={toggleModule}
                                />
                            </CardContent>
                        </TabContent>
                    </TabRoot>

                    {activeTab !== MODULES_TAB && (
                        <CardFooter className="flex justify-end pt-6">
                            <Button
                                type="submit"
                                disabled={form.processing}
                                pending={form.processing}
                            >
                                <Save className="size-4" />
                                {t('common.save')}
                            </Button>
                        </CardFooter>
                    )}
                </Card>
            </form>

            <ResourceConfirmDialog
                pending={pendingTab}
                onClose={() => setPendingTab(null)}
                onConfirm={() =>
                    pendingTab?.run({ onFinish: () => setPendingTab(null) })
                }
            />
        </>
    );
}

Application.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'settings.app_settings_title'),
            href: SettingController.index.url(),
            icon: <Settings />,
        },
    ],
});
