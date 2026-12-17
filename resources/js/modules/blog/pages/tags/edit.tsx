import { useForm } from '@inertiajs/react';
import { Tags } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { useTranslations } from '@/hooks/use-translations';
import { TagFields } from '@/modules/blog/components/tag-fields';
import type {
    TagFormData,
    TagFormProps,
} from '@/modules/blog/components/tag-fields';
import { edit, index, update } from '@/routes/tags';

type Props = TagFormProps & { model: { id: number } };

function nameOf({ model, defaultLocale }: Props): string {
    return model.translations[defaultLocale]?.name ?? '';
}

export default function Edit(props: Props) {
    const t = useTranslations();
    const { model, locales, defaultLocale } = props;
    const form = useForm<TagFormData>({
        translations: model.translations,
    });

    return (
        <ResourceEditContent
            pageTitle={`Edit tag ${nameOf(props)}`}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            titles={{ create: t('tags.new'), edit: t('tags.edit') }}
            backHref={index.url()}
        >
            <TagFields
                form={form}
                locales={locales}
                defaultLocale={defaultLocale}
            />
        </ResourceEditContent>
    );
}

Edit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tags', href: index.url(), icon: <Tags /> },
        {
            title: `Edit tag ${nameOf(props)}`,
            href: edit.url(props.model.id),
        },
    ],
});
