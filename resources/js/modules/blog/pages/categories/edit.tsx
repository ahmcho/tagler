import { useForm } from '@inertiajs/react';
import { Folder } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { CategoryFields } from '@/modules/blog/components/category-fields';
import type {
    CategoryFormData,
    CategoryFormProps,
} from '@/modules/blog/components/category-fields';
import { edit, index, update } from '@/routes/categories';

type Props = CategoryFormProps & { model: { id: number } };

function nameOf({ model, defaultLocale }: Props): string {
    return model.translations[defaultLocale]?.name ?? '';
}

export default function Edit(props: Props) {
    const { model, locales, defaultLocale } = props;
    const form = useForm<CategoryFormData>({
        translations: model.translations,
    });

    return (
        <ResourceEditContent
            pageTitle={`Edit category ${nameOf(props)}`}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            resourceName="category"
            backHref={index.url()}
        >
            <CategoryFields
                form={form}
                locales={locales}
                defaultLocale={defaultLocale}
            />
        </ResourceEditContent>
    );
}

Edit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Categories', href: index.url(), icon: <Folder /> },
        {
            title: `Edit category ${nameOf(props)}`,
            href: edit.url(props.model.id),
        },
    ],
});
