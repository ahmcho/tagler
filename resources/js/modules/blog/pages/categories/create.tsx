import { useForm } from '@inertiajs/react';
import { Folder } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { CategoryFields } from '@/modules/blog/components/category-fields';
import type {
    CategoryFormData,
    CategoryFormProps,
} from '@/modules/blog/components/category-fields';
import { create, index, store } from '@/routes/categories';

export default function Create({
    model,
    locales,
    defaultLocale,
}: CategoryFormProps) {
    const t = useTranslations();
    const form = useForm<CategoryFormData>({
        parent_id: model.parent ? Number(model.parent.value) : null,
        translations: model.translations,
    });

    return (
        <ResourceCreateContent
            pageTitle={t('categories.new')}
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            titles={{ create: t('categories.new'), edit: t('categories.edit') }}
            backHref={index.url()}
        >
            <CategoryFields
                model={model}
                form={form}
                locales={locales}
                defaultLocale={defaultLocale}
            />
        </ResourceCreateContent>
    );
}

Create.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'categories.title'),
            href: index.url(),
            icon: <Folder />,
        },
        {
            title: translate(page.translations, 'categories.new'),
            href: create.url(),
        },
    ],
});
