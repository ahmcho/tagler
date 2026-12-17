import { useForm } from '@inertiajs/react';
import { Folder } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { useTranslations } from '@/hooks/use-translations';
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
        translations: model.translations,
    });

    return (
        <ResourceCreateContent
            pageTitle="New category"
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            titles={{ create: t('categories.new'), edit: t('categories.edit') }}
            backHref={index.url()}
        >
            <CategoryFields
                form={form}
                locales={locales}
                defaultLocale={defaultLocale}
            />
        </ResourceCreateContent>
    );
}

Create.layout = {
    breadcrumbs: [
        { title: 'Categories', href: index.url(), icon: <Folder /> },
        { title: 'New category', href: create.url() },
    ],
};
