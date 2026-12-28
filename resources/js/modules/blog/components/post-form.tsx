import type { InertiaFormProps } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { TextArea } from 'react-aria-components';
import { SearchableList } from '@/components/searchable-list';
import type { SelectOption } from '@/components/searchable-list';
import { SearchableMultiList } from '@/components/searchable-multi-list';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useSearch } from '@/hooks/use-search';
import { useTranslations } from '@/hooks/use-translations';
import type {
    SocialNetworkOption,
    SocialPostValue,
} from '@/modules/blog/components/social-post-fields';
import { SocialPostList } from '@/modules/blog/components/social-post-list';
import { MediaPickerField } from '@/modules/media/picker';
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
import {
    authorsSearch,
    categoriesSearch,
    seriesSearch,
    tagsSearch,
} from '@/routes/posts';

export type PostTranslationFormData = {
    title: string;
    subtitle: string;
    slug: string;
    /** Plain text shown in lists and used as the automatic description. */
    excerpt: string;
    body: string;
    body_format: BodyFormatValue;
    meta: SeoMetaFormData;
};

export type PostFormData = {
    status: ContentStatus;
    /** Publish date as `YYYY-MM-DD`, or empty. */
    publish_date: string;
    /** Publish time as `HH:mm` (24-hour), or empty. */
    publish_time: string;
    author_id: number | null;
    series_id: number | null;
    /** Place in the series. Empty means "by publish date". */
    series_position: string;
    /** Uuid of the cover image, or null. */
    cover: string | null;
    category_ids: number[];
    tag_ids: number[];
    /** The PHP code section. The server sends null to users who may not edit it. */
    code: string | null;
    /** The linked social media posts, in display order. */
    social_posts: SocialPostValue[];
    translations: Record<string, PostTranslationFormData>;
};

/** The form model the controller sends. The selects get their current option with its label. */
export type PostModel = {
    id: number | null;
    status: ContentStatus;
    publish_date: string | null;
    publish_time: string | null;
    author: SelectOption | null;
    series: SelectOption | null;
    series_position: number | null;
    categories: SelectOption[];
    tags: SelectOption[];
    cover: string | null;
    code: string | null;
    social_posts: SocialPostValue[];
    translations: Record<string, PostTranslationFormData>;
};

/** The props every post form page receives from the controller. */
export type PostFormProps = {
    model: PostModel;
    locales: ContentLocaleOption[];
    defaultLocale: string;
    excerptMaxLength: number;
    metaAutomatic: Record<string, SeoMetaAutomatic>;
    metaStrings: SeoMetaStrings;
    /** Null when code sections are off or the user may not edit them. */
    codeField: CodeSectionField | null;
    socialNetworks: SocialNetworkOption[];
    socialPostsMax: number;
};

type SearchItem = { id: number; name: string };

const toOption = (item: SearchItem): SelectOption => ({
    value: item.id,
    label: item.name,
});

function escapeHtml(text: string): string {
    return text
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;');
}

/** The error of a list field or of any of its items, for example `tag_ids.2`. */
function listError(errors: object, name: string): string | undefined {
    return Object.entries(errors as Record<string, string>).find(
        ([key]) => key === name || key.startsWith(`${name}.`),
    )?.[1];
}

/** The initial `useForm` data of a post model. */
export function postFormData(model: PostModel): PostFormData {
    return {
        status: model.status,
        publish_date: model.publish_date ?? '',
        publish_time: model.publish_time ?? '',
        author_id: model.author ? Number(model.author.value) : null,
        series_id: model.series ? Number(model.series.value) : null,
        series_position:
            model.series_position === null ? '' : String(model.series_position),
        cover: model.cover,
        category_ids: model.categories.map((option) => Number(option.value)),
        tag_ids: model.tags.map((option) => Number(option.value)),
        code: model.code,
        social_posts: model.social_posts,
        translations: model.translations,
    };
}

/**
 * Post fields, in the tabs of `ContentFormLayout`. Post-wide fields sit in the side column. The shared
 * `ResourceForm` provides the form and buttons.
 */
export function PostFields({
    form,
    model,
    locales,
    defaultLocale,
    excerptMaxLength,
    metaAutomatic,
    metaStrings,
    codeField,
    socialNetworks,
    socialPostsMax,
    sideExtra,
}: PostFormProps & {
    form: InertiaFormProps<PostFormData>;
    /** Shown last in the side column, for example the preview links and the history. */
    sideExtra?: ReactNode;
}) {
    const t = useTranslations();
    const [author, setAuthor] = useState(model.author);
    const [series, setSeries] = useState(model.series);
    const [categories, setCategories] = useState(model.categories);
    const [tags, setTags] = useState(model.tags);
    const authors = useSearch<SearchItem>({ route: authorsSearch, toOption });
    const seriesOptions = useSearch<SearchItem>({
        route: seriesSearch,
        toOption,
    });
    const categoryOptions = useSearch<SearchItem>({
        route: categoriesSearch,
        toOption,
    });
    const tagOptions = useSearch<SearchItem>({ route: tagsSearch, toOption });
    const searchMessages = {
        loadingMessage: t('common.searching'),
        noOptionsMessage: t('common.no_options'),
    };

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
                    excerptMaxLength={excerptMaxLength}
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
                        statusHelp={t('posts.status_help')}
                    />

                    <div className="flex flex-col gap-1.5">
                        <FieldLabel htmlFor="post-author">
                            {t('posts.author')}
                        </FieldLabel>
                        <SearchableList
                            inputId="post-author"
                            placeholder={t('common.search_placeholder')}
                            {...searchMessages}
                            loadOptions={authors.loadOptions}
                            value={author}
                            onChange={(option) => {
                                setAuthor(option);
                                form.setData(
                                    'author_id',
                                    option ? Number(option.value) : null,
                                );
                            }}
                            hasError={Boolean(form.errors.author_id)}
                        />
                        <ErrorMessage message={form.errors.author_id} />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <FieldLabel htmlFor="post-series">
                            {t('series.title')}
                        </FieldLabel>
                        <SearchableList
                            inputId="post-series"
                            placeholder={t('posts.no_series')}
                            {...searchMessages}
                            loadOptions={seriesOptions.loadOptions}
                            value={series}
                            onChange={(option) => {
                                setSeries(option);
                                form.setData((data) => ({
                                    ...data,
                                    series_id: option
                                        ? Number(option.value)
                                        : null,
                                    series_position: '',
                                }));
                            }}
                            hasError={Boolean(form.errors.series_id)}
                        />
                        <ErrorMessage message={form.errors.series_id} />
                    </div>

                    <TextField
                        value={form.data.series_position}
                        onChange={(value) =>
                            form.setData('series_position', value)
                        }
                        invalid={Boolean(form.errors.series_position)}
                        disabled={form.data.series_id === null}
                        className="flex w-full flex-col gap-1.5"
                    >
                        <FieldLabel>{t('posts.part_number')}</FieldLabel>
                        <Input className="w-full" inputMode="numeric" />
                        <FieldDescription>
                            {t('posts.part_number_help')}
                        </FieldDescription>
                        <FieldError>{form.errors.series_position}</FieldError>
                    </TextField>

                    <div className="flex flex-col gap-1.5">
                        <FieldLabel htmlFor="post-categories">
                            {t('categories.title')}
                        </FieldLabel>
                        <SearchableMultiList
                            inputId="post-categories"
                            placeholder={t('common.search_placeholder')}
                            {...searchMessages}
                            loadOptions={categoryOptions.loadOptions}
                            value={categories}
                            onChange={(options) => {
                                setCategories(options);
                                form.setData(
                                    'category_ids',
                                    options.map((option) =>
                                        Number(option.value),
                                    ),
                                );
                            }}
                            hasError={Boolean(
                                listError(form.errors, 'category_ids'),
                            )}
                        />
                        <ErrorMessage
                            message={listError(form.errors, 'category_ids')}
                        />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <FieldLabel htmlFor="post-tags">
                            {t('tags.title')}
                        </FieldLabel>
                        <SearchableMultiList
                            inputId="post-tags"
                            placeholder={t('common.search_placeholder')}
                            {...searchMessages}
                            loadOptions={tagOptions.loadOptions}
                            value={tags}
                            onChange={(options) => {
                                setTags(options);
                                form.setData(
                                    'tag_ids',
                                    options.map((option) =>
                                        Number(option.value),
                                    ),
                                );
                            }}
                            hasError={Boolean(
                                listError(form.errors, 'tag_ids'),
                            )}
                        />
                        <ErrorMessage
                            message={listError(form.errors, 'tag_ids')}
                        />
                    </div>

                    <MediaPickerField
                        label={t('posts.cover')}
                        value={form.data.cover}
                        onChange={(uuid) => form.setData('cover', uuid)}
                        accept="image/*"
                        description={t('posts.cover_help')}
                        error={form.errors.cover}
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
            socialTab={{
                label: t('posts.social.list'),
                content: (
                    <SocialPostList
                        networks={socialNetworks}
                        max={socialPostsMax}
                        value={form.data.social_posts}
                        onChange={(socialPosts) =>
                            form.setData('social_posts', socialPosts)
                        }
                        errors={form.errors}
                        clearErrors={(keys) =>
                            form.clearErrors(
                                ...(keys as (keyof PostFormData)[]),
                            )
                        }
                    />
                ),
            }}
        />
    );
}

function LocaleFields({
    form,
    code,
    isDefault,
    excerptMaxLength,
}: {
    form: InertiaFormProps<PostFormData>;
    code: string;
    isDefault: boolean;
    excerptMaxLength: number;
}) {
    const t = useTranslations();
    const translation = form.data.translations[code];
    const field = (name: keyof PostTranslationFormData) =>
        `translations.${code}.${name}`;

    if (!translation) {
        return null;
    }

    const setFields = (values: Partial<PostTranslationFormData>) =>
        form.setData('translations', {
            ...form.data.translations,
            [code]: { ...translation, ...values },
        });

    const textField = (name: 'title' | 'subtitle' | 'slug', label: string) => (
        <TextField
            value={translation[name]}
            onChange={(value) => setFields({ [name]: value })}
            invalid={Boolean(errorFor(form.errors, field(name)))}
            className="flex w-full flex-col gap-1.5"
        >
            <FieldLabel>{label}</FieldLabel>
            <Input className="w-full" />
            <FieldError>{errorFor(form.errors, field(name))}</FieldError>
        </TextField>
    );

    return (
        <>
            <p className="text-sm text-title-50">
                {isDefault
                    ? t('pages.default_locale_hint')
                    : t('pages.optional_locale_hint')}
            </p>

            {textField('title', t('common.title'))}
            {textField('subtitle', t('common.subtitle'))}
            {textField('slug', t('common.url_slug'))}

            <TextField
                value={translation.excerpt}
                onChange={(value) => setFields({ excerpt: value })}
                invalid={Boolean(errorFor(form.errors, field('excerpt')))}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('posts.excerpt')}</FieldLabel>
                <TextArea
                    rows={3}
                    maxLength={excerptMaxLength}
                    className="w-full max-w-full resize-y rounded-lg border border-base-300 bg-input-background px-4 py-2.5 text-title-50 outline-none placeholder:text-input-placeholder-text focus:border-input-primary-focus-border focus:ring-4 focus:ring-input-primary-focus-border/20 data-invalid:border-input-error-focus-border data-invalid:focus:ring-input-error-focus-border/20"
                />
                <FieldDescription>
                    {t('posts.excerpt_help')}{' '}
                    {Array.from(translation.excerpt).length} /{' '}
                    {excerptMaxLength}
                </FieldDescription>
                <FieldError>
                    {errorFor(form.errors, field('excerpt'))}
                </FieldError>
            </TextField>

            <div className="flex flex-col gap-3">
                <FieldLabel>{t('common.body')}</FieldLabel>
                <RichTextEditor
                    value={translation.body}
                    format={translation.body_format}
                    onChange={(body, bodyFormat) =>
                        setFields({ body, body_format: bodyFormat })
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
    form: InertiaFormProps<PostFormData>;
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
                // The server reads an excerpt as escaped text, then as HTML, so the form does the same.
                body: translation.excerpt.trim()
                    ? escapeHtml(translation.excerpt)
                    : translation.body,
                bodyFormat: translation.excerpt.trim()
                    ? 'html'
                    : translation.body_format,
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
