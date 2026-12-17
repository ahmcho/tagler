import { Head } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { ResourceActionButtons } from '@/components/resource/resource-action-buttons';
import { ResourceDetails } from '@/components/resource/resource-details';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { userRowActions } from '@/modules/auth/components/user-row-actions';
import type { UserRecord } from '@/modules/auth/components/user-row-actions';
import { index, show } from '@/routes/users';

type Props = {
    user: UserRecord;
};

export default function Show({ user }: Props) {
    const t = useTranslations();

    return (
        <>
            <Head title={`${t('users.show_prefix')} ${user.name}`} />

            <div className="space-y-6">
                <ResourceDetails
                    items={[
                        { label: t('users.name'), value: user.name },
                        { label: t('users.email'), value: user.email },
                        {
                            label: t('common.created_at'),
                            value: user.created_at,
                        },
                    ]}
                    actions={
                        <ResourceActionButtons
                            actions={userRowActions(user, t)}
                            target={user}
                        />
                    }
                />
            </div>
        </>
    );
}

Show.layout = (page: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'users.title'),
            href: index.url(),
            icon: <Users />,
        },
        {
            title: page.user.name,
            href: show.url(page.user.id),
        },
    ],
});
