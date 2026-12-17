import { Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { ResourceActionButtons } from '@/components/resource/resource-action-buttons';
import { ResourceDetails } from '@/components/resource/resource-details';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { roleRowActions } from '@/modules/auth/components/role-row-actions';
import type { RoleRecord } from '@/modules/auth/components/role-row-actions';
import { index, show } from '@/routes/roles';

type Props = {
    role: RoleRecord;
};

export default function Show({ role }: Props) {
    const t = useTranslations();

    return (
        <>
            <Head title={`${t('roles.show_prefix')} ${role.name}`} />

            <div className="space-y-6">
                <ResourceDetails
                    items={[
                        { label: t('roles.name'), value: role.name },
                        {
                            label: t('roles.guard_name'),
                            value: role.guard_name,
                        },
                        {
                            label: t('common.created_at'),
                            value: role.created_at,
                        },
                        {
                            label: t('roles.permissions'),
                            value:
                                role.permissions.length === 0 ? (
                                    t('roles.no_permissions')
                                ) : (
                                    <ul className="flex flex-wrap gap-2">
                                        {role.permissions.map((permission) => (
                                            <li
                                                key={permission.id}
                                                className="rounded-md bg-gray-100 px-2 py-1 font-mono text-xs dark:bg-gray-800"
                                            >
                                                {permission.name}
                                            </li>
                                        ))}
                                    </ul>
                                ),
                        },
                    ]}
                    actions={
                        <ResourceActionButtons
                            actions={roleRowActions(role, t)}
                            target={role}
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
            title: translate(page.translations, 'roles.title'),
            href: index.url(),
            icon: <ShieldCheck />,
        },
        {
            title: page.role.name,
            href: show.url(page.role.id),
        },
    ],
});
