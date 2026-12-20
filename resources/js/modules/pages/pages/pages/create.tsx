import { useForm } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import type {
    PageCodeField,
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
    codeField: PageCodeField | null;
    locales: PageLocaleOption[];
    defaultLocale: string;
    model: PageFormData & { id: null };
};

export default function Create({
    model,
    parents,
    layoutField,
    codeField,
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
        code: model.code,
        translations: model.translations,
    });

    return (
        <ResourceCreateContent
            pageTitle={t('pages.new')}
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
                codeField={codeField}
                locales={locales}
                defaultLocale={defaultLocale}
            />
        </ResourceCreateContent>
    );
}

Create.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'pages.title'),
            href: index.url(),
            icon: <FileText />,
        },
        {
            title: translate(page.translations, 'pages.new'),
            href: create.url(),
        },
    ],
});
