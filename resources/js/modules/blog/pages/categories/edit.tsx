import { useForm } from '@inertiajs/react';
import { Folder } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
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
    const t = useTranslations();
    const { model, locales, defaultLocale } = props;
    const form = useForm<CategoryFormData>({
        parent_id: model.parent ? Number(model.parent.value) : null,
        translations: model.translations,
    });

    return (
        <ResourceEditContent
            pageTitle={t('categories.edit_named', { name: nameOf(props) })}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            titles={{ create: t('categories.new'), edit: t('categories.edit') }}
            backHref={index.url()}
        >
            <CategoryFields
                model={model}
                form={form}
                locales={locales}
                defaultLocale={defaultLocale}
            />
        </ResourceEditContent>
    );
}

Edit.layout = (props: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'categories.title'),
            href: index.url(),
            icon: <Folder />,
        },
        {
            title: translate(props.translations, 'categories.edit_named', {
                name: nameOf(props),
            }),
            href: edit.url(props.model.id),
        },
    ],
});
