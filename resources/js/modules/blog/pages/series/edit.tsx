import { useForm } from '@inertiajs/react';
import { Library } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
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
            pageTitle={t('series.edit_named', { title: titleOf(props) })}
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

Edit.layout = (props: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'series.title'),
            href: index.url(),
            icon: <Library />,
        },
        {
            title: translate(props.translations, 'series.edit_named', {
                title: titleOf(props),
            }),
            href: edit.url(props.model.id),
        },
    ],
});
