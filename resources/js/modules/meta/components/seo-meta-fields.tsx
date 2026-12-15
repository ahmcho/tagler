import { TriangleAlert } from 'lucide-react';
import { SelectField } from '@/components/select-field';
import {
    Alert,
    AlertContent,
    AlertIndicator,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { Toggle } from '@/components/tailgrids/core/toggle';
import { TwitterCardEnum } from '@/types/generated';
import {
    automaticTwitterMeta,
    DESCRIPTION_LENGTH,
    TITLE_HINT_LENGTH,
} from '../lib/automatic-meta';
import type { AutomaticMetaText } from '../lib/automatic-meta';
import type {
    SeoMetaAutomatic,
    SeoMetaFormData,
    SeoMetaStrings,
} from '../types';
import { MetaImageField } from './meta-image-field';
import { MetaTextField } from './meta-text-field';

type Props = {
    value: SeoMetaFormData;
    onChange: (value: SeoMetaFormData) => void;
    /** Live values from the content being edited. */
    automaticText: AutomaticMetaText;
    /** Values only the server knows: the automatic image and the content's own address. */
    automatic: SeoMetaAutomatic | undefined;
    strings: SeoMetaStrings;
    /** The error of one meta field, for example `seo_title`. */
    errorFor: (field: keyof SeoMetaFormData) => string | undefined;
};

/**
 * The "Search and social" section of one locale. Shared by every content type that has meta.
 */
export function SeoMetaFields({
    value,
    onChange,
    automaticText,
    automatic,
    strings,
    errorFor,
}: Props) {
    const set = <K extends keyof SeoMetaFormData>(
        field: K,
        next: SeoMetaFormData[K],
    ) => onChange({ ...value, [field]: next });

    const title = value.seo_title ?? automaticText.seo_title;
    const socialTitle = value.seo_title ?? automaticText.og_title;
    const description = value.seo_description ?? automaticText.seo_description;
    const address = value.canonical_url || automatic?.canonical_url || '';
    const twitter = automaticTwitterMeta({
        title: value.og_title ?? socialTitle,
        description: value.og_description ?? description,
        hasImage: Boolean(
            value.twitter_image || value.og_image || automatic?.og_image,
        ),
    });
    const cardLabels: Record<TwitterCardEnum, string> = {
        [TwitterCardEnum.Summary]: strings.twitter_card_summary,
        [TwitterCardEnum.SummaryLargeImage]:
            strings.twitter_card_summary_large_image,
    };

    return (
        <section className="flex flex-col gap-6 rounded-xl border border-base-200 p-4 md:p-6">
            <div className="flex flex-col gap-1">
                <h3 className="text-base font-semibold text-title-50">
                    {strings.section_title}
                </h3>
                <p className="text-sm text-text-50">
                    {strings.section_description}
                </p>
            </div>

            <SearchPreview
                title={title}
                address={address}
                description={description}
                label={strings.preview}
                emptyDescription={strings.preview_no_description}
            />

            <MetaTextField
                label={strings.seo_title}
                value={value.seo_title}
                automatic={automaticText.seo_title}
                onChange={(next) => set('seo_title', next)}
                strings={strings}
                hintLength={TITLE_HINT_LENGTH}
                maxLength={255}
                error={errorFor('seo_title')}
            />
            <MetaTextField
                label={strings.seo_description}
                value={value.seo_description}
                automatic={automaticText.seo_description}
                onChange={(next) => set('seo_description', next)}
                strings={strings}
                hintLength={DESCRIPTION_LENGTH}
                maxLength={500}
                error={errorFor('seo_description')}
            />
            <div className="grid gap-6 lg:grid-cols-2">
                <div className="flex min-w-0 flex-col gap-6">
                    <MetaTextField
                        label={strings.og_title}
                        value={value.og_title}
                        automatic={socialTitle}
                        onChange={(next) => set('og_title', next)}
                        strings={strings}
                        maxLength={255}
                        error={errorFor('og_title')}
                    />
                    <MetaTextField
                        label={strings.og_description}
                        value={value.og_description}
                        automatic={description}
                        onChange={(next) => set('og_description', next)}
                        strings={strings}
                        maxLength={500}
                        error={errorFor('og_description')}
                    />
                    <MetaImageField
                        label={strings.og_image}
                        value={value.og_image}
                        onChange={(next) => set('og_image', next)}
                        automatic={automatic?.og_image ?? null}
                        strings={strings}
                        error={errorFor('og_image')}
                        alt={{
                            value: value.og_image_alt,
                            onChange: (next) => set('og_image_alt', next),
                            fallback: value.og_title ?? socialTitle,
                            error: errorFor('og_image_alt'),
                        }}
                    />
                </div>
                <div className="flex min-w-0 flex-col gap-6">
                    <MetaTextField
                        label={strings.twitter_title}
                        value={value.twitter_title}
                        automatic={twitter.twitter_title}
                        onChange={(next) => set('twitter_title', next)}
                        strings={strings}
                        maxLength={255}
                        error={errorFor('twitter_title')}
                    />
                    <MetaTextField
                        label={strings.twitter_description}
                        value={value.twitter_description}
                        automatic={twitter.twitter_description}
                        onChange={(next) => set('twitter_description', next)}
                        strings={strings}
                        maxLength={500}
                        error={errorFor('twitter_description')}
                    />
                    <div className="flex flex-col gap-1.5">
                        <SelectField
                            label={strings.twitter_card}
                            value={value.twitter_card ?? ''}
                            onChange={(next) =>
                                set(
                                    'twitter_card',
                                    next === ''
                                        ? null
                                        : (next as TwitterCardEnum),
                                )
                            }
                            allOptionLabel={`${strings.automatic}: ${cardLabels[twitter.twitter_card]}`}
                            options={Object.values(TwitterCardEnum).map(
                                (card) => ({
                                    value: card,
                                    label: cardLabels[card],
                                }),
                            )}
                        />
                        {errorFor('twitter_card') && (
                            <p className="text-sm text-input-error">
                                {errorFor('twitter_card')}
                            </p>
                        )}
                    </div>
                    <MetaImageField
                        label={strings.twitter_image}
                        value={value.twitter_image}
                        onChange={(next) => set('twitter_image', next)}
                        automatic={null}
                        emptyLabel={strings.twitter_uses_og}
                        strings={strings}
                        error={errorFor('twitter_image')}
                    />
                </div>
            </div>

            <div className="flex flex-col gap-3">
                <Toggle
                    label={strings.noindex}
                    checked={value.noindex}
                    onChange={(event) =>
                        onChange({
                            ...value,
                            noindex: event.target.checked,
                            canonical_url: event.target.checked
                                ? null
                                : value.canonical_url,
                        })
                    }
                />
                {value.noindex && (
                    <Alert status="warning" className="max-w-none">
                        <AlertIndicator>
                            <TriangleAlert />
                        </AlertIndicator>
                        <AlertContent>
                            <AlertTitle>{strings.noindex_warning}</AlertTitle>
                        </AlertContent>
                    </Alert>
                )}
                <Toggle
                    label={strings.nofollow}
                    checked={value.nofollow}
                    onChange={(event) => set('nofollow', event.target.checked)}
                />
            </div>

            <details className="group flex flex-col gap-3">
                <summary className="w-fit cursor-pointer text-sm font-medium text-title-50">
                    {strings.advanced}
                </summary>
                <TextField
                    value={value.keywords ?? ''}
                    onChange={(next) =>
                        set('keywords', next === '' ? null : next)
                    }
                    invalid={Boolean(errorFor('keywords'))}
                    className="mt-3 flex w-full flex-col gap-1.5"
                >
                    <FieldLabel>{strings.keywords}</FieldLabel>
                    <Input className="w-full" maxLength={255} />
                    <FieldDescription>{strings.keywords_help}</FieldDescription>
                    <FieldError>{errorFor('keywords')}</FieldError>
                </TextField>
                <TextField
                    value={value.canonical_url ?? ''}
                    onChange={(next) =>
                        set('canonical_url', next === '' ? null : next)
                    }
                    disabled={value.noindex}
                    invalid={Boolean(errorFor('canonical_url'))}
                    className="mt-3 flex w-full flex-col gap-1.5"
                >
                    <FieldLabel>{strings.canonical_url}</FieldLabel>
                    <Input
                        className="w-full"
                        type="url"
                        maxLength={2048}
                        placeholder={automatic?.canonical_url ?? ''}
                    />
                    <FieldDescription>
                        {value.noindex
                            ? strings.canonical_disabled
                            : strings.canonical_help}
                    </FieldDescription>
                    <FieldError>{errorFor('canonical_url')}</FieldError>
                </TextField>
            </details>
        </section>
    );
}

/** A small search result as a search engine shows it: address, title, description. */
function SearchPreview({
    title,
    address,
    description,
    label,
    emptyDescription,
}: {
    title: string;
    address: string;
    description: string;
    label: string;
    emptyDescription: string;
}) {
    return (
        <div className="flex flex-col gap-1.5">
            <FieldLabel>{label}</FieldLabel>
            <div className="flex flex-col gap-1 rounded-lg border border-base-200 bg-background-100 p-4">
                <span className="truncate text-xs text-text-50">{address}</span>
                <span className="truncate text-lg text-primary-500">
                    {title}
                </span>
                <span className="line-clamp-2 text-sm text-text-50">
                    {description || emptyDescription}
                </span>
            </div>
        </div>
    );
}
