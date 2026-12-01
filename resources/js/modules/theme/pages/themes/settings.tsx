import { router, useForm } from '@inertiajs/react';
import { Eye, Palette, Save, X } from 'lucide-react';
import type { FormEvent } from 'react';
import { ResourcePage } from '@/components/resource/resource-page';
import { Button } from '@/components/tailgrids/core/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { FieldGroup } from '@/components/tailgrids/core/field';
import { ThemeSettingFields } from '@/modules/theme/components/theme-setting-fields';
import type {
    ThemeSettingField,
    ThemeSettingsData,
} from '@/modules/theme/components/theme-setting-fields';
import { index, preview } from '@/routes/themes';
import { update } from '@/routes/themes/settings';

type HistoryEntry = {
    action: string;
    version: string;
    user: string | null;
    created_at: string;
};

type Props = {
    theme: {
        slug: string;
        name: string;
        version: string;
        description: string | null;
        author: string | null;
        active: boolean;
    };
    fields: ThemeSettingField[];
    values: Record<string, string>;
    font_labels: Record<string, string>;
    history: HistoryEntry[];
};

const ACTION_LABELS: Record<string, string> = {
    installed: 'Installed',
    updated: 'Updated',
    activated: 'Activated',
    settings_updated: 'Settings saved',
};

export default function Settings({
    theme,
    fields,
    values,
    font_labels,
    history,
}: Props) {
    const form = useForm<ThemeSettingsData>({ values });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.submit('put', update.url(theme.slug), { preserveScroll: true });
    };

    return (
        <ResourcePage title={`${theme.name} settings`}>
            <Card>
                <CardHeader>
                    <CardTitle>{theme.name}</CardTitle>
                    <CardDescription>
                        Version {theme.version}
                        {theme.author ? `, by ${theme.author}` : ''}
                        {theme.active ? ', active' : ''}
                        {theme.description ? `. ${theme.description}` : ''}
                    </CardDescription>
                </CardHeader>

                <form noValidate onSubmit={submit}>
                    <CardContent>
                        <FieldGroup>
                            <ThemeSettingFields
                                fields={fields}
                                fontLabels={font_labels}
                                form={form}
                            />
                        </FieldGroup>
                    </CardContent>

                    <CardFooter className="flex flex-wrap justify-end gap-2 pt-6">
                        <Button
                            type="button"
                            appearance="outline"
                            onPress={() => router.visit(index.url())}
                        >
                            <X className="size-4" />
                            Back
                        </Button>
                        <Button
                            type="button"
                            appearance="outline"
                            onPress={() =>
                                window.open(
                                    preview.url([theme.slug, 'home']),
                                    '_blank',
                                    'noopener',
                                )
                            }
                        >
                            <Eye className="size-4" />
                            Preview
                        </Button>
                        <Button
                            type="submit"
                            disabled={form.processing}
                            pending={form.processing}
                        >
                            <Save className="size-4" />
                            Save
                        </Button>
                    </CardFooter>
                </form>
            </Card>

            <Card className="mt-6">
                <CardHeader>
                    <CardTitle>History</CardTitle>
                    <CardDescription>
                        The newest changes to this theme.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {history.length === 0 ? (
                        <span className="text-sm text-title-50">
                            No history yet.
                        </span>
                    ) : (
                        <ul className="divide-stroke divide-y text-sm">
                            {history.map((entry, index) => (
                                <li
                                    key={`${entry.created_at}-${index}`}
                                    className="flex flex-wrap justify-between gap-2 py-2"
                                >
                                    <span>
                                        {ACTION_LABELS[entry.action] ??
                                            entry.action}{' '}
                                        (v{entry.version})
                                    </span>
                                    <span className="text-title-50">
                                        {entry.user ?? 'System'},{' '}
                                        {entry.created_at}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </ResourcePage>
    );
}

Settings.layout = {
    breadcrumbs: [
        {
            title: 'Themes',
            href: index.url(),
            icon: <Palette />,
        },
        {
            title: 'Settings',
            href: '#',
            icon: <Palette />,
        },
    ],
};
