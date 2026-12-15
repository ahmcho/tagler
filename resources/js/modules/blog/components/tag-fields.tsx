import type { InertiaFormProps } from '@inertiajs/react';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { errorFor } from '@/modules/pages/components/content-form-fields';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';

type TagTranslation = { name: string; slug: string };

export type TagFormData = {
    translations: Record<string, TagTranslation>;
};

export type TagFormProps = {
    model: { id: number | null } & TagFormData;
    locales: ContentLocaleOption[];
    defaultLocale: string;
};

/** A name and a URL slug per language. Only the default language is required. */
export function TagFields({
    form,
    locales,
    defaultLocale,
}: {
    form: InertiaFormProps<TagFormData>;
    locales: ContentLocaleOption[];
    defaultLocale: string;
}) {
    return (
        <>
            <p className="text-sm text-title-50">
                The tag page lives at /language/blog/tag/slug. Leave a language
                empty to give the tag no page in it.
            </p>
            {locales.map((locale) => {
                const translation = form.data.translations[locale.code] ?? {
                    name: '',
                    slug: '',
                };
                const required = locale.code === defaultLocale ? ' *' : '';
                const field = (name: keyof TagTranslation, label: string) => {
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
                            <FieldLabel className="flex items-center gap-2">
                                <LocaleFlag
                                    country={locale.country}
                                    label={locale.name}
                                />
                                {label} ({locale.name}){required}
                            </FieldLabel>
                            <Input className="w-full" />
                            <FieldError>
                                {errorFor(form.errors, key)}
                            </FieldError>
                        </TextField>
                    );
                };

                return (
                    <div
                        key={locale.code}
                        className="grid gap-6 md:grid-cols-2"
                    >
                        {field('name', 'Name')}
                        {field('slug', 'URL slug')}
                    </div>
                );
            })}
        </>
    );
}
