import type { InertiaFormProps } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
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
import type { CodeSectionField } from '@/modules/pages/components/code-section-field';
import {
    ErrorMessage,
    errorFor,
} from '@/modules/pages/components/content-form-fields';
import type {
    ContentLocaleOption,
    ContentStatus,
} from '@/modules/pages/components/content-form-fields';
import { ContentFormLayout } from '@/modules/pages/components/content-form-layout';
import { PublishFields } from '@/modules/pages/components/publish-fields';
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

export type PageCodeField = CodeSectionField;

type Props = {
    form: InertiaFormProps<PageFormData>;
    parents: PageParentOption[];
    layoutField: PageLayoutField;
    /** Null when code sections are off or the user may not edit them. */
    codeField: PageCodeField | null;
    locales: PageLocaleOption[];
    defaultLocale: string;
    /** Shown last in the side column, for example the preview links and the history. */
    sideExtra?: ReactNode;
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
 * Page fields, in the tabs of `ContentFormLayout`. Page-wide fields sit in the side column. The shared
 * `ResourceForm` provides the form and buttons.
 */
export function PageFields({
    form,
    parents,
    layoutField,
    codeField,
    locales,
    defaultLocale,
    sideExtra,
}: Props) {
    const t = useTranslations();
    const { metaAutomatic, metaStrings } = usePage<PageMetaProps>().props;

    return (
        <ContentFormLayout
            locales={locales}
            defaultLocale={defaultLocale}
            errors={form.errors}
            processing={form.processing}
            renderContent={(code) => (
                <LocaleFields
                    form={form}
                    code={code}
                    isDefault={code === defaultLocale}
                />
            )}
            side={
                <>
                    <PublishFields
                        data={form.data}
                        errors={form.errors}
                        onChange={(values, staleErrors) => {
                            form.setData((data) => ({ ...data, ...values }));
                            form.clearErrors(...staleErrors);
                        }}
                        statusHelp={t('pages.status_help')}
                    />

                    <ParentSelect form={form} parents={parents} />

                    <SelectField
                        label={layoutField.label}
                        value={form.data.layout}
                        onChange={(value) => form.setData('layout', value)}
                        options={layoutField.options}
                        allOptionLabel={layoutField.default_label}
                    />

                    {sideExtra}
                </>
            }
            searchLabel={metaStrings.section_title}
            renderSearch={(code) => (
                <SearchFields
                    form={form}
                    code={code}
                    metaAutomatic={metaAutomatic[code]}
                    metaStrings={metaStrings}
                />
            )}
            codeField={codeField}
            code={form.data.code}
            onCodeChange={(code) => form.setData('code', code)}
        />
    );
}

function LocaleFields({
    form,
    code,
    isDefault,
}: {
    form: InertiaFormProps<PageFormData>;
    code: string;
    isDefault: boolean;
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
        </>
    );
}

/** The search and social meta of one language. */
function SearchFields({
    form,
    code,
    metaAutomatic,
    metaStrings,
}: {
    form: InertiaFormProps<PageFormData>;
    code: string;
    metaAutomatic: SeoMetaAutomatic | undefined;
    metaStrings: SeoMetaStrings;
}) {
    const translation = form.data.translations[code];

    if (!translation) {
        return null;
    }

    return (
        <SeoMetaFields
            value={translation.meta}
            onChange={(meta) =>
                form.setData('translations', {
                    ...form.data.translations,
                    [code]: { ...translation, meta },
                })
            }
            automaticText={automaticMetaText({
                title: translation.title,
                body: translation.body,
                bodyFormat: translation.body_format,
                titleSuffix: metaAutomatic?.title_suffix,
            })}
            automatic={metaAutomatic}
            strings={metaStrings}
            errorFor={(name) =>
                errorFor(form.errors, `translations.${code}.meta.${name}`)
            }
        />
    );
}
