import { useForm } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { ResourceEditContent } from '@/components/resource/resource-edit-content';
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
import { edit, index, show, update } from '@/routes/notifications';

type Props = { model: NotificationModel & { id: number } };

export default function Edit({ model }: Props) {
    const t = useTranslations();
    const form = useForm<NotificationFormData>(notificationFormData(model));

    return (
        <ResourceEditContent
            pageTitle={t('notifications.edit_named', { name: model.title })}
            model={model}
            form={form}
            storeUrl={null}
            updateUrl={update.url(model.id)}
            backHref={show.url(model.id)}
        >
            <NotificationFields form={form} subscribers={model.subscribers} />
        </ResourceEditContent>
    );
}

Edit.layout = ({
    model,
    translations,
}: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(translations, 'notifications.title'),
            href: index.url(),
            icon: <Bell />,
        },
        { title: model.title, href: show.url(model.id) },
        {
            title: translate(translations, 'common.edit'),
            href: edit.url(model.id),
        },
    ],
});
