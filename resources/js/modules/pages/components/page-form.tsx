import type { InertiaFormProps } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import { today } from '@internationalized/date';
import { useState } from 'react';
import { CodeEditor } from '@/components/code-editor';
import {
    DatePickerField,
    toCalendarDate,
} from '@/components/date-picker-field';
import { SelectField } from '@/components/select-field';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import {
    Select,
    SelectContent,
    SelectIndicator,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/tailgrids/core/select';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import { SeoMetaFields } from '@/modules/meta/components/seo-meta-fields';
import { automaticMetaText } from '@/modules/meta/lib/automatic-meta';
import type {
    SeoMetaAutomatic,
    SeoMetaFormData,
    SeoMetaStrings,
} from '@/modules/meta/types';
import {
    ErrorMessage,
    errorFor,
    LocaleTabs,
    PublishTimeField,
    StatusSelect,
} from '@/modules/pages/components/content-form-fields';
import type {
    ContentLocaleOption,
    ContentStatus,
} from '@/modules/pages/components/content-form-fields';
import {
    publishError,
    scheduleError,
    SERVER_TIME_ZONE,
} from '@/modules/pages/components/page-schedule';
import { RichTextEditor } from '@/modules/pages/components/rich-text-editor';
import type { BodyFormatValue } from '@/modules/pages/components/rich-text-editor';

export type PageParentOption = {
    id: number;
    title: string;
    path: string;
};

export type PageLocaleOption = ContentLocaleOption;

export type PageStatus = ContentStatus;

/** The meta props the page create and edit controllers send. */
type PageMetaProps = {
    metaAutomatic: Record<string, SeoMetaAutomatic>;
    metaStrings: SeoMetaStrings;
};

/** Select key for "No parent". React Aria keys cannot be null. */
const NO_PARENT_KEY = '__none__';

export type PageTranslationFormData = {
    title: string;
    subtitle: string;
    slug: string;
    /** The locale's body, as written in its format. Empty when the locale has none. */
    body: string;
    /** Whether the body is rich text (HTML) or Markdown. */
    body_format: BodyFormatValue;
    /** Search and social meta of the locale. Null fields are automatic. */
    meta: SeoMetaFormData;
};

export type PageFormData = {
    parent_id: number | null;
    status: PageStatus;
    /** Publish date as `YYYY-MM-DD`, or empty. */
    publish_date: string;
    /** Publish time as `HH:mm` (24-hour), or empty. */
    publish_time: string;
    /** A layout of the active theme, or empty for the theme's default layout. */
    layout: string;
    /** The PHP code section. The server sends null to users who may not edit it. */
    code: string | null;
    translations: Record<string, PageTranslationFormData>;
};

/** The layout select, built by the server with translated labels. */
export type PageLayoutField = {
    label: string;
    /** The label of the empty value, which uses the theme's default layout. */
    default_label: string;
    options: string[];
};

/** The code section editor, built by the server with translated labels. */
export type PageCodeField = {
    label: string;
    help: string;
};

type Props = {
    form: InertiaFormProps<PageFormData>;
    parents: PageParentOption[];
    layoutField: PageLayoutField;
    /** Null when code sections are off or the user may not edit them. */
    codeField: PageCodeField | null;
    locales: PageLocaleOption[];
    defaultLocale: string;
};

function parentKey(parentId: number | null): string {
    return parentId === null ? NO_PARENT_KEY : String(parentId);
}

function parentIdFromKey(key: unknown): number | null {
    return String(key) === NO_PARENT_KEY ? null : Number(key);
}

type PageFormProps = { form: InertiaFormProps<PageFormData> };

function ParentSelect({
    form,
    parents,
}: PageFormProps & { parents: PageParentOption[] }) {
    const t = useTranslations();

    return (
        <div className="flex flex-col gap-1.5">
            <Select
                value={parentKey(form.data.parent_id)}
                onChange={(key) =>
                    form.setData('parent_id', parentIdFromKey(key))
                }
                isInvalid={Boolean(form.errors.parent_id)}
            >
                <SelectLabel>{t('pages.parent')}</SelectLabel>
                <SelectTrigger>
                    <SelectValue />
                    <SelectIndicator />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem id={NO_PARENT_KEY}>
                        {t('pages.no_parent')}
                    </SelectItem>
                    {parents.map((parent) => (
                        <SelectItem key={parent.id} id={String(parent.id)}>
                            {parent.title} ({parent.path})
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <ErrorMessage message={form.errors.parent_id} />
        </div>
    );
}

/**
 * Page fields. Page-wide fields come first. The locale tabs hold the fields
 * that differ per language. The shared `ResourceForm` provides the form and buttons.
 */
export function PageFields({
    form,
    parents,
    layoutField,
    codeField,
    locales,
    defaultLocale,
}: Props) {
    const t = useTranslations();
    const [activeLocale, setActiveLocale] = useState(defaultLocale);
    const { timeHourCycle, dateFormat, metaAutomatic, metaStrings } =
        usePage<PageMetaProps>().props;

    const scheduleIssue = scheduleError(
        form.data.status,
        form.data.publish_date,
        form.data.publish_time,
    );
    const isScheduled = form.data.status === 'scheduled';

    return (
        <>
            <div className="grid gap-6 md:grid-cols-2">
                <ParentSelect form={form} parents={parents} />
                <StatusSelect
                    value={form.data.status}
                    onChange={(status) => {
                        form.setData('status', status);
                        form.clearErrors('publish_date', 'publish_time');
                    }}
                    error={form.errors.status}
                    helpText={t('pages.status_help')}
                />

                <DatePickerField
                    label={t('common.publish_date')}
                    value={toCalendarDate(form.data.publish_date)}
                    onChange={(next) => {
                        form.setData(
                            'publish_date',
                            next ? next.toString() : '',
                        );
                        form.clearErrors('publish_date');
                    }}
                    minValue={isScheduled ? today(SERVER_TIME_ZONE) : undefined}
                    displayFormat={dateFormat}
                    error={publishError(
                        form.errors.publish_date,
                        scheduleIssue,
                        'publish_date',
                        t,
                    )}
                />

                <PublishTimeField
                    value={form.data.publish_time}
                    onChange={(next) => {
                        form.setData('publish_time', next);
                        form.clearErrors('publish_time');
                    }}
                    hourCycle={timeHourCycle}
                    error={publishError(
                        form.errors.publish_time,
                        scheduleIssue,
                        'publish_time',
                        t,
                    )}
                />

                <SelectField
                    label={layoutField.label}
                    value={form.data.layout}
                    onChange={(value) => form.setData('layout', value)}
                    options={layoutField.options}
                    allOptionLabel={layoutField.default_label}
                />
            </div>

            <div className="flex flex-col gap-4">
                <LocaleTabs
                    locales={locales}
                    activeLocale={activeLocale}
                    errors={form.errors}
                    onSelect={setActiveLocale}
                />

                {locales
                    .filter((locale) => locale.code === activeLocale)
                    .map((locale) => (
                        <div
                            key={locale.code}
                            role="tabpanel"
                            className="flex flex-col gap-6"
                        >
                            <LocaleFields
                                form={form}
                                code={locale.code}
                                isDefault={locale.code === defaultLocale}
                                metaAutomatic={metaAutomatic[locale.code]}
                                metaStrings={metaStrings}
                            />
                        </div>
                    ))}
            </div>

            {codeField && (
                <div className="flex flex-col gap-3">
                    <FieldLabel>{codeField.label}</FieldLabel>
                    <p className="text-sm text-title-50">{codeField.help}</p>
                    <CodeEditor
                        value={form.data.code ?? ''}
                        onChange={(code) => form.setData('code', code)}
                        mode="php"
                        label={codeField.label}
                        hasError={Boolean(form.errors.code)}
                    />
                    <ErrorMessage message={form.errors.code} />
                </div>
            )}
        </>
    );
}

function LocaleFields({
    form,
    code,
    isDefault,
    metaAutomatic,
    metaStrings,
}: {
    form: InertiaFormProps<PageFormData>;
    code: string;
    isDefault: boolean;
    metaAutomatic: SeoMetaAutomatic | undefined;
    metaStrings: SeoMetaStrings;
}) {
    const t = useTranslations();
    const translation = form.data.translations[code];
    const field = (name: keyof PageTranslationFormData) =>
        `translations.${code}.${name}`;

    if (!translation) {
        return null;
    }

    const setField = (name: keyof PageTranslationFormData, value: unknown) =>
        form.setData('translations', {
            ...form.data.translations,
            [code]: { ...translation, [name]: value },
        });

    return (
        <>
            <p className="text-sm text-title-50">
                {isDefault
                    ? t('pages.default_locale_hint')
                    : t('pages.optional_locale_hint')}
            </p>

            <TextField
                value={translation.title}
                onChange={(value) => setField('title', value)}
                invalid={Boolean(errorFor(form.errors, field('title')))}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('common.title')}</FieldLabel>
                <Input className="w-full" />
                <FieldError>{errorFor(form.errors, field('title'))}</FieldError>
            </TextField>

            <TextField
                value={translation.subtitle}
                onChange={(value) => setField('subtitle', value)}
                invalid={Boolean(errorFor(form.errors, field('subtitle')))}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('common.subtitle')}</FieldLabel>
                <Input className="w-full" />
                <FieldError>
                    {errorFor(form.errors, field('subtitle'))}
                </FieldError>
            </TextField>

            <TextField
                value={translation.slug}
                onChange={(value) => setField('slug', value)}
                invalid={Boolean(errorFor(form.errors, field('slug')))}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('common.url_slug')}</FieldLabel>
                <Input className="w-full" />
                <FieldError>{errorFor(form.errors, field('slug'))}</FieldError>
            </TextField>

            <div className="flex flex-col gap-3">
                <FieldLabel>{t('common.body')}</FieldLabel>
                <RichTextEditor
                    value={translation.body}
                    format={translation.body_format}
                    onChange={(body, bodyFormat) =>
                        form.setData('translations', {
                            ...form.data.translations,
                            [code]: {
                                ...translation,
                                body,
                                body_format: bodyFormat,
                            },
                        })
                    }
                    invalid={Boolean(errorFor(form.errors, field('body')))}
                />
                <ErrorMessage message={errorFor(form.errors, field('body'))} />
            </div>

            <SeoMetaFields
                value={translation.meta}
                onChange={(meta) => setField('meta', meta)}
                automaticText={automaticMetaText({
                    title: translation.title,
                    body: translation.body,
                    bodyFormat: translation.body_format,
                    titleSuffix: metaAutomatic?.title_suffix,
                })}
                automatic={metaAutomatic}
                strings={metaStrings}
                errorFor={(name) =>
                    errorFor(form.errors, `${field('meta')}.${name}`)
                }
            />
        </>
    );
}
