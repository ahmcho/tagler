import { useForm } from '@inertiajs/react';
import { Library } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { useTranslations } from '@/hooks/use-translations';
import { SeriesFields } from '@/modules/blog/components/series-fields';
import type {
    SeriesFormData,
    SeriesFormProps,
} from '@/modules/blog/components/series-fields';
import { SeriesParts } from '@/modules/blog/components/series-parts';
import type { SeriesPart } from '@/modules/blog/components/series-parts';
import { edit, index, update } from '@/routes/series';

type Props = SeriesFormProps & {
    model: { id: number };
    parts: SeriesPart[];
};

function titleOf({ model, defaultLocale }: Props): string {
    return model.translations[defaultLocale]?.title ?? '';
}

export default function Edit(props: Props) {
    const t = useTranslations();
    const { model, locales, defaultLocale, parts } = props;
    const form = useForm<SeriesFormData>({ translations: model.translations });

    return (
        <ResourceEditContent
            pageTitle={`Edit series ${titleOf(props)}`}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            titles={{ create: t('series.new'), edit: t('series.edit') }}
            backHref={index.url()}
        >
            <SeriesFields
                form={form}
                locales={locales}
                defaultLocale={defaultLocale}
            />
            {/* The order saves on its own button, so it never mixes with the title form. */}
            <SeriesParts
                key={parts.map((part) => part.id).join(',')}
                seriesId={model.id}
                parts={parts}
            />
        </ResourceEditContent>
    );
}

Edit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Series', href: index.url(), icon: <Library /> },
        {
            title: `Edit series ${titleOf(props)}`,
            href: edit.url(props.model.id),
        },
    ],
});
