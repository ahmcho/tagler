import { useForm } from '@inertiajs/react';
import { Contact } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import {
    SubscriberFields,
    subscriberFormData,
} from '@/modules/notifications/components/subscriber-fields';
import type {
    SubscriberFormData,
    SubscriberModel,
} from '@/modules/notifications/components/subscriber-fields';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';
import { edit, index, update } from '@/routes/subscribers';

type Props = {
    model: SubscriberModel & { id: number };
    locales: ContentLocaleOption[];
};

const nameOf = ({ model }: Props): string => model.email ?? `#${model.id}`;

export default function Edit(props: Props) {
    const t = useTranslations();
    const { model, locales } = props;
    const form = useForm<SubscriberFormData>(subscriberFormData(model));

    return (
        <ResourceEditContent
            pageTitle={t('subscribers.edit_named', { name: nameOf(props) })}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            backHref={index.url()}
        >
            <SubscriberFields form={form} locales={locales} />
        </ResourceEditContent>
    );
}

Edit.layout = (props: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'subscribers.title'),
            href: index.url(),
            icon: <Contact />,
        },
        {
            title: translate(props.translations, 'subscribers.edit_named', {
                name: nameOf(props),
            }),
            href: edit.url(props.model.id),
        },
    ],
});
