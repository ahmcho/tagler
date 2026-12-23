import type { InertiaFormProps } from '@inertiajs/react';
import { useState } from 'react';
import { SearchableList } from '@/components/searchable-list';
import type { SelectOption } from '@/components/searchable-list';
import { FieldError, FieldLabel } from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextField } from '@/components/tailgrids/core/text-field';
import { useSearch } from '@/hooks/use-search';
import { useTranslations } from '@/hooks/use-translations';
import {
    ErrorMessage,
    errorFor,
    LocaleTabPanels,
} from '@/modules/pages/components/content-form-fields';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';
import { parentSearch } from '@/routes/categories';

type CategoryTranslation = { name: string; slug: string };

export type CategoryFormData = {
    parent_id: number | null;
    translations: Record<string, CategoryTranslation>;
};

export type CategoryFormProps = {
    model: {
        id: number | null;
        parent: SelectOption | null;
        translations: CategoryFormData['translations'];
    };
    locales: ContentLocaleOption[];
    defaultLocale: string;
};

/** The parent, then a name and a URL slug per language. Only the default language is required. */
export function CategoryFields({
    model,
    form,
    locales,
    defaultLocale,
}: {
    model: CategoryFormProps['model'];
    form: InertiaFormProps<CategoryFormData>;
    locales: ContentLocaleOption[];
    defaultLocale: string;
}) {
    const t = useTranslations();
    const [parent, setParent] = useState(model.parent);
    const parents = useSearch<{ id: number; name: string }>({
        route: (options) =>
            parentSearch({
                query: {
                    ...options?.query,
                    category: model.id ?? undefined,
                },
            }),
        toOption: (item) => ({ value: item.id, label: item.name }),
    });

    return (
        <>
            <div className="flex flex-col gap-1.5">
                <FieldLabel htmlFor="category-parent">
                    {t('categories.parent')}
                </FieldLabel>
                <SearchableList
                    inputId="category-parent"
                    placeholder={t('categories.no_parent')}
                    loadingMessage={t('common.searching')}
                    noOptionsMessage={t('common.no_options')}
                    loadOptions={parents.loadOptions}
                    value={parent}
                    onChange={(option) => {
                        setParent(option);
                        form.setData(
                            'parent_id',
                            option ? Number(option.value) : null,
                        );
                    }}
                    hasError={Boolean(form.errors.parent_id)}
                />
                <ErrorMessage message={form.errors.parent_id} />
            </div>
            <p className="text-sm text-title-50">
                {t('categories.fields_intro')}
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
                                    ? t('categories.default_locale_hint')
                                    : t('categories.optional_locale_hint')}
                            </p>
                            <div className="grid gap-6 md:grid-cols-2">
                                {field('name', t('common.name'))}
                                {field('slug', t('common.url_slug'))}
                            </div>
                        </>
                    );
                }}
            </LocaleTabPanels>
        </>
    );
}
