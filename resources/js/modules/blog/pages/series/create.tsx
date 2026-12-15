import { useForm } from '@inertiajs/react';
import { Library } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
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
    const form = useForm<SeriesFormData>({ translations: model.translations });

    return (
        <ResourceCreateContent
            pageTitle="New series"
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            resourceName="series"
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

Create.layout = {
    breadcrumbs: [
        { title: 'Series', href: index.url(), icon: <Library /> },
        { title: 'New series', href: create.url() },
    ],
};
