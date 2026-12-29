import { useForm } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { ResourceCreateContent } from '@/components/resource/resource-create-content';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import {
    NotificationFields,
    notificationFormData,
} from '@/modules/notifications/components/notification-fields';
import type {
    NotificationFormData,
    NotificationModel,
} from '@/modules/notifications/components/notification-fields';
import { create, index, store } from '@/routes/notifications';

export default function Create({ model }: { model: NotificationModel }) {
    const t = useTranslations();
    const form = useForm<NotificationFormData>(notificationFormData(model));

    return (
        <ResourceCreateContent
            pageTitle={t('notifications.new')}
            model={model}
            form={form}
            storeUrl={store.url()}
            updateUrl={null}
            backHref={index.url()}
        >
            <NotificationFields form={form} subscribers={model.subscribers} />
        </ResourceCreateContent>
    );
}

Create.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'notifications.title'),
            href: index.url(),
            icon: <Bell />,
        },
        {
            title: translate(page.translations, 'notifications.new'),
            href: create.url(),
        },
    ],
});
