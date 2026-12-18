import { useForm } from '@inertiajs/react';
import { Library } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { SeriesFields } from '@/modules/blog/components/series-fields';
import type {
    SeriesFormData,
    SeriesFormProps,
} from '@/modules/blog/components/series-fields';
import { create, index, store } from '@/routes/series';

export default function Create({
    model,
    locales,
    defaultLocale,
}: SeriesFormProps) {
    const t = useTranslations();
    const form = useForm<SeriesFormData>({ translations: model.translations });

    return (
        <ResourceCreateContent
            pageTitle={t('series.new')}
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            titles={{ create: t('series.new'), edit: t('series.edit') }}
            backHref={index.url()}
        >
            <SeriesFields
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
            title: translate(page.translations, 'series.title'),
            href: index.url(),
            icon: <Library />,
        },
        {
            title: translate(page.translations, 'series.new'),
            href: create.url(),
        },
    ],
});
