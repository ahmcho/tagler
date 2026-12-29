import { useForm } from '@inertiajs/react';
import { Contact } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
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
import { create, index, store } from '@/routes/subscribers';

type Props = { model: SubscriberModel; locales: ContentLocaleOption[] };

export default function Create({ model, locales }: Props) {
    const t = useTranslations();
    const form = useForm<SubscriberFormData>(subscriberFormData(model));

    return (
        <ResourceCreateContent
            pageTitle={t('subscribers.new')}
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            backHref={index.url()}
        >
            <SubscriberFields form={form} locales={locales} />
        </ResourceCreateContent>
    );
}

Create.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'subscribers.title'),
            href: index.url(),
            icon: <Contact />,
        },
        {
            title: translate(page.translations, 'subscribers.new'),
            href: create.url(),
        },
    ],
});
