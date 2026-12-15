import type { InertiaFormProps } from '@inertiajs/react';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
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
    return (
        <>
            <p className="text-sm text-title-50">
                The series title shows in the box above each part. Leave a
                language empty to show no series box in it.
            </p>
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
                                    ? 'The default language. Title is required.'
                                    : 'Leave title empty to skip this language.'}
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
                                <FieldLabel>Title</FieldLabel>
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
