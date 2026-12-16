import { router, useForm } from '@inertiajs/react';
import { Eye, Palette, Save, X } from 'lucide-react';
import type { FormEvent } from 'react';
import { TextArea } from 'react-aria-components';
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
import {
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { ThemeSettingFields } from '@/modules/theme/components/theme-setting-fields';
import type {
    ThemeSettingField,
    ThemeSettingsData,
} from '@/modules/theme/components/theme-setting-fields';
import { index, preview, update as updateDetails } from '@/routes/themes';
import { update } from '@/routes/themes/settings';

type HistoryEntry = {
    action: string;
    source: string | null;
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

export default function Settings({
    theme,
    fields,
    values,
    font_labels,
    history,
}: Props) {
    const form = useForm<ThemeSettingsData>({ values });
    const details = useForm({
        name: theme.name,
        description: theme.description ?? '',
    });

    const submitDetails = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        details.put(updateDetails.url(theme.slug), { preserveScroll: true });
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.submit('put', update.url(theme.slug), { preserveScroll: true });
    };

    return (
        <ResourcePage title={`${theme.name} settings`}>
            <Card className="mb-6">
                <CardHeader>
                    <CardTitle>Details</CardTitle>
                    <CardDescription>
                        The name and description in the theme list.
                    </CardDescription>
                </CardHeader>

                <form noValidate onSubmit={submitDetails}>
                    <CardContent>
                        <FieldGroup>
                            <TextField
                                value={details.data.name}
                                onChange={(value) =>
                                    details.setData('name', value)
                                }
                                invalid={Boolean(details.errors.name)}
                                className="flex w-full flex-col gap-1.5"
                            >
                                <FieldLabel>Name</FieldLabel>
                                <Input className="w-full" />
                                <FieldError>{details.errors.name}</FieldError>
                            </TextField>
                            <TextField
                                value={details.data.description}
                                onChange={(value) =>
                                    details.setData('description', value)
                                }
                                invalid={Boolean(details.errors.description)}
                                className="flex w-full flex-col gap-1.5"
                            >
                                <FieldLabel>Description</FieldLabel>
                                <TextArea
                                    rows={3}
                                    className="w-full max-w-full resize-y rounded-lg border border-base-300 bg-input-background px-4 py-2.5 text-title-50 outline-none placeholder:text-input-placeholder-text focus:border-input-primary-focus-border focus:ring-4 focus:ring-input-primary-focus-border/20 data-invalid:border-input-error-focus-border data-invalid:focus:ring-input-error-focus-border/20"
                                />
                                <FieldError>
                                    {details.errors.description}
                                </FieldError>
                            </TextField>
                        </FieldGroup>
                    </CardContent>

                    <CardFooter className="flex justify-end pt-6">
                        <Button
                            type="submit"
                            disabled={details.processing}
                            pending={details.processing}
                        >
                            <Save className="size-4" />
                            Save details
                        </Button>
                    </CardFooter>
                </form>
            </Card>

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
                        {fields.length === 0 ? (
                            <span className="text-sm text-title-50">
                                This theme has no settings.
                            </span>
                        ) : (
                            <FieldGroup>
                                <ThemeSettingFields
                                    fields={fields}
                                    fontLabels={font_labels}
                                    form={form}
                                />
                            </FieldGroup>
                        )}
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
                        {fields.length > 0 && (
                            <Button
                                type="submit"
                                disabled={form.processing}
                                pending={form.processing}
                            >
                                <Save className="size-4" />
                                Save
                            </Button>
                        )}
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
                                        {entry.action}
                                        {entry.source !== null &&
                                            ` ${entry.source}`}{' '}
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
