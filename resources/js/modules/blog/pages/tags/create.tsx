import { useForm } from '@inertiajs/react';
import { Tags } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { TagFields } from '@/modules/blog/components/tag-fields';
import type {
    TagFormData,
    TagFormProps,
} from '@/modules/blog/components/tag-fields';
import { create, index, store } from '@/routes/tags';

export default function Create({
    model,
    locales,
    defaultLocale,
}: TagFormProps) {
    const t = useTranslations();
    const form = useForm<TagFormData>({
        translations: model.translations,
    });

    return (
        <ResourceCreateContent
            pageTitle={t('tags.new')}
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            titles={{ create: t('tags.new'), edit: t('tags.edit') }}
            backHref={index.url()}
        >
            <TagFields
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
            title: translate(page.translations, 'tags.title'),
            href: index.url(),
            icon: <Tags />,
        },
        {
            title: translate(page.translations, 'tags.new'),
            href: create.url(),
        },
    ],
});
