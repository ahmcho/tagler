import { Head, router } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { ResourceDetails } from '@/components/resource/resource-details';
import { Button } from '@/components/tailgrids/core/button';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { index, show } from '@/routes/permissions';
import { index as rolesIndex, show as roleShow } from '@/routes/roles';

type Props = {
    permission: {
        id: number;
        name: string;
        description: string | null;
        guard_name: string;
        roles: { id: number; name: string }[];
        created_at: string;
    };
};

export default function Show({ permission }: Props) {
    const t = useTranslations();

    return (
        <>
            <Head
                title={`${t('permissions.show_prefix')} ${permission.name}`}
            />

            <div className="space-y-6">
                <ResourceDetails
                    items={[
                        {
                            label: t('permissions.description'),
                            value: permission.description ?? '—',
                        },
                        {
                            label: t('permissions.guard_name'),
                            value: permission.guard_name,
                        },
                        {
                            label: t('common.created_at'),
                            value: permission.created_at,
                        },
                        {
                            label: t('permissions.roles_with_permission'),
                            value:
                                permission.roles.length === 0 ? (
                                    t('permissions.no_roles')
                                ) : (
                                    <ul className="flex flex-wrap gap-2">
                                        {permission.roles.map((role) => (
                                            <li key={role.id}>
                                                <Button
                                                    appearance="outline"
                                                    onPress={() =>
                                                        router.visit(
                                                            roleShow.url(
                                                                role.id,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    {role.name}
                                                </Button>
                                            </li>
                                        ))}
                                    </ul>
                                ),
                        },
                    ]}
                />

                <div className="flex justify-end">
                    <Button
                        appearance="outline"
                        onPress={() =>
                            router.visit(
                                rolesIndex.url({
                                    query: { permission: permission.id },
                                }),
                            )
                        }
                    >
                        {t('permissions.filter_roles')}
                    </Button>
                </div>
            </div>
        </>
    );
}

Show.layout = (page: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'permissions.title'),
            href: index.url(),
            icon: <KeyRound />,
        },
        {
            title: page.permission.name,
            href: show.url(page.permission.id),
        },
    ],
});
