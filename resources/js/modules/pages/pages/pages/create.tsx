import { useForm } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { useTranslations } from '@/hooks/use-translations';
import type {
    PageFormData,
    PageLayoutField,
    PageLocaleOption,
    PageParentOption,
} from '@/modules/pages/components/page-form';
import { PageFields } from '@/modules/pages/components/page-form';
import { create, index, store } from '@/routes/pages';

type Props = {
    parents: PageParentOption[];
    layoutField: PageLayoutField;
    locales: PageLocaleOption[];
    defaultLocale: string;
    model: PageFormData & { id: null };
};

export default function Create({
    model,
    parents,
    layoutField,
    locales,
    defaultLocale,
}: Props) {
    const t = useTranslations();
    const form = useForm<PageFormData>({
        parent_id: model.parent_id,
        status: model.status,
        publish_date: model.publish_date ?? '',
        publish_time: model.publish_time ?? '',
        layout: model.layout,
        translations: model.translations,
    });

    return (
        <ResourceCreateContent
            pageTitle="New page"
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            titles={{ create: t('pages.new'), edit: t('pages.edit') }}
            backHref={index.url()}
        >
            <PageFields
                form={form}
                parents={parents}
                layoutField={layoutField}
                locales={locales}
                defaultLocale={defaultLocale}
            />
        </ResourceCreateContent>
    );
}

Create.layout = {
    breadcrumbs: [
        {
            title: 'Pages',
            href: index.url(),
            icon: <FileText />,
        },
        {
            title: 'New page',
            href: create.url(),
        },
    ],
};
