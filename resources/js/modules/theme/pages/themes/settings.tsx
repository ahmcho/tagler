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
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { ThemeRevisionsCard } from '@/modules/theme/components/theme-revisions-card';
import type { ThemeRevisionEntry } from '@/modules/theme/components/theme-revisions-card';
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
    revisions: ThemeRevisionEntry[];
    translations: Translations;
};

export default function Settings({
    theme,
    fields,
    values,
    font_labels,
    history,
    revisions,
}: Props) {
    const t = useTranslations();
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
        <ResourcePage title={t('themes.settings_title', { name: theme.name })}>
            <Card className="mb-6">
                <CardHeader>
                    <CardTitle>{t('themes.details')}</CardTitle>
                    <CardDescription>
                        {t('themes.details_description')}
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
                                <FieldLabel>{t('common.name')}</FieldLabel>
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
                                <FieldLabel>
                                    {t('common.description')}
                                </FieldLabel>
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
                            {t('themes.save_details')}
                        </Button>
                    </CardFooter>
                </form>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{theme.name}</CardTitle>
                    <CardDescription>
                        {[
                            t('themes.version_number', {
                                version: theme.version,
                            }),
                            theme.author &&
                                t('themes.by_author', {
                                    author: theme.author,
                                }),
                            theme.active && t('themes.is_active'),
                        ]
                            .filter(Boolean)
                            .join(', ')}
                        {theme.description ? `. ${theme.description}` : ''}
                    </CardDescription>
                </CardHeader>

                <form noValidate onSubmit={submit}>
                    <CardContent>
                        {fields.length === 0 ? (
                            <span className="text-sm text-title-50">
                                {t('themes.no_settings')}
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
                            {t('common.back')}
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
                            {t('common.preview')}
                        </Button>
                        {fields.length > 0 && (
                            <Button
                                type="submit"
                                disabled={form.processing}
                                pending={form.processing}
                            >
                                <Save className="size-4" />
                                {t('common.save')}
                            </Button>
                        )}
                    </CardFooter>
                </form>
            </Card>

            <Card className="mt-6">
                <CardHeader>
                    <CardTitle>{t('themes.history')}</CardTitle>
                    <CardDescription>
                        {t('themes.history_description')}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {history.length === 0 ? (
                        <span className="text-sm text-title-50">
                            {t('themes.no_history')}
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
                                        {entry.user ?? t('common.system')},{' '}
                                        {entry.created_at}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>

            <ThemeRevisionsCard slug={theme.slug} revisions={revisions} />
        </ResourcePage>
    );
}

Settings.layout = (page: Props) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'themes.title'),
            href: index.url(),
            icon: <Palette />,
        },
        {
            title: translate(page.translations, 'common.settings'),
            href: '#',
            icon: <Palette />,
        },
    ],
});
