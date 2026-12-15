import type { InertiaFormProps } from '@inertiajs/react';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import {
    errorFor,
    LocaleTabPanels,
} from '@/modules/pages/components/content-form-fields';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';

type CategoryTranslation = { name: string; slug: string };

export type CategoryFormData = {
    translations: Record<string, CategoryTranslation>;
};

export type CategoryFormProps = {
    model: { id: number | null } & CategoryFormData;
    locales: ContentLocaleOption[];
    defaultLocale: string;
};

/** A name and a URL slug per language. Only the default language is required. */
export function CategoryFields({
    form,
    locales,
    defaultLocale,
}: {
    form: InertiaFormProps<CategoryFormData>;
    locales: ContentLocaleOption[];
    defaultLocale: string;
}) {
    return (
        <>
            <p className="text-sm text-title-50">
                The category page lives at /language/blog/category/slug. Leave a
                language empty to give the category no page in it.
            </p>
            <LocaleTabPanels
                locales={locales}
                defaultLocale={defaultLocale}
                errors={form.errors}
            >
                {(locale, isDefault) => {
                    const translation = form.data.translations[locale.code] ?? {
                        name: '',
                        slug: '',
                    };
                    const field = (
                        name: keyof CategoryTranslation,
                        label: string,
                    ) => {
                        const key = `translations.${locale.code}.${name}`;

                        return (
                            <TextField
                                value={translation[name]}
                                onChange={(value) =>
                                    form.setData('translations', {
                                        ...form.data.translations,
                                        [locale.code]: {
                                            ...translation,
                                            [name]: value,
                                        },
                                    })
                                }
                                invalid={Boolean(errorFor(form.errors, key))}
                                className="flex w-full flex-col gap-1.5"
                            >
                                <FieldLabel>{label}</FieldLabel>
                                <Input className="w-full" />
                                <FieldError>
                                    {errorFor(form.errors, key)}
                                </FieldError>
                            </TextField>
                        );
                    };

                    return (
                        <>
                            <p className="text-sm text-title-50">
                                {isDefault
                                    ? 'The default language. Name and slug are required.'
                                    : 'Leave name and slug empty to skip this language.'}
                            </p>
                            <div className="grid gap-6 md:grid-cols-2">
                                {field('name', 'Name')}
                                {field('slug', 'URL slug')}
                            </div>
                        </>
                    );
                }}
            </LocaleTabPanels>
        </>
    );
}
