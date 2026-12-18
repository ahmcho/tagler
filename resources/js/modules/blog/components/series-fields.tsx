import type { InertiaFormProps } from '@inertiajs/react';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useTranslations } from '@/hooks/use-translations';
import {
    errorFor,
    LocaleTabPanels,
} from '@/modules/pages/components/content-form-fields';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';

export type SeriesFormData = {
    translations: Record<string, { title: string }>;
};

export type SeriesFormProps = {
    model: { id: number | null } & SeriesFormData;
    locales: ContentLocaleOption[];
    defaultLocale: string;
};

/** One title per language. Only the default language is required. */
export function SeriesFields({
    form,
    locales,
    defaultLocale,
}: {
    form: InertiaFormProps<SeriesFormData>;
    locales: ContentLocaleOption[];
    defaultLocale: string;
}) {
    const t = useTranslations();

    return (
        <>
            <p className="text-sm text-title-50">{t('series.fields_intro')}</p>
            <LocaleTabPanels
                locales={locales}
                defaultLocale={defaultLocale}
                errors={form.errors}
            >
                {(locale, isDefault) => {
                    const key = `translations.${locale.code}.title`;

                    return (
                        <>
                            <p className="text-sm text-title-50">
                                {isDefault
                                    ? t('series.default_locale_hint')
                                    : t('series.optional_locale_hint')}
                            </p>
                            <TextField
                                value={
                                    form.data.translations[locale.code]
                                        ?.title ?? ''
                                }
                                onChange={(title) =>
                                    form.setData('translations', {
                                        ...form.data.translations,
                                        [locale.code]: { title },
                                    })
                                }
                                invalid={Boolean(errorFor(form.errors, key))}
                                className="flex w-full flex-col gap-1.5"
                            >
                                <FieldLabel>{t('common.title')}</FieldLabel>
                                <Input className="w-full" />
                                <FieldError>
                                    {errorFor(form.errors, key)}
                                </FieldError>
                            </TextField>
                        </>
                    );
                }}
            </LocaleTabPanels>
        </>
    );
}
