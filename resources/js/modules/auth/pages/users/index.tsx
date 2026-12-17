import { router } from '@inertiajs/react';
import { Eye, Plus, Users } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type { SelectOption } from '@/components/searchable-list';
import { Button } from '@/components/tailgrids/core/button';
import { useAbility } from '@/hooks/use-ability';
import { useSearch } from '@/hooks/use-search';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import type { TranslateFn } from '@/hooks/use-translations';
import { userRowActions } from '@/modules/auth/components/user-row-actions';
import type { UserRecord } from '@/modules/auth/components/user-row-actions';
import { UserStatusBadge } from '@/modules/auth/components/user-status-badge';
import { search as rolesSearch } from '@/routes/roles';
import { create, index, show } from '@/routes/users';

type Props = {
    users: {
        data: UserRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: { sort?: string; direction?: 'asc' | 'desc'; role?: number };
    selectedRole: { id: number; name: string } | null;
};

function getColumns(t: TranslateFn): DataTableColumn<UserRecord>[] {
    return [
        {
            key: 'name',
            header: t('users.name'),
            accessor: 'name',
            sortable: true,
        },
        {
            key: 'email',
            header: t('users.email'),
            accessor: 'email',
            sortable: true,
        },
        {
            key: 'status',
            header: t('users.status'),
            cell: (user) => <UserStatusBadge status={user.status} />,
            sortable: true,
        },
    ];
}

export default function Index({ users, filters, selectedRole }: Props) {
    const ability = useAbility();
    const t = useTranslations();
    const { loadOptions: loadRoles } = useSearch<{ id: number; name: string }>({
        route: rolesSearch,
        toOption: (role) => ({ value: role.id, label: role.name }),
    });

    return (
        <ResourcePage title={t('users.title')}>
            <ResourceIndexContent<UserRecord>
                caption={t('users.title')}
                subtitle={
                    ability('users.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            {t('users.new')}
                        </Button>
                    ) : undefined
                }
                indexUrl={index.url()}
                dataKey="users"
                query={filters}
                pagination={{
                    currentPage: users.current_page,
                    lastPage: users.last_page,
                    total: users.total,
                }}
                rows={users.data}
                columns={getColumns(t)}
                getRowId={(user) => user.id}
                emptyState={t('users.empty')}
                filters={{
                    title: t('users.filter_title'),
                    description: t('users.filter_description'),
                    fields: [
                        {
                            type: 'searchable',
                            name: 'role',
                            label: t('users.roles'),
                            placeholder: t('users.role_search_placeholder'),
                            loadingMessage: t('common.searching'),
                            noOptionsMessage: t('users.no_roles_found'),
                            loadOptions: loadRoles,
                            initialOption: selectedRole
                                ? toOption(selectedRole)
                                : null,
                        },
                    ],
                }}
                rowActions={(user) => [
                    {
                        key: 'view',
                        label: t('common.view'),
                        icon: <Eye className="size-4" />,
                        tone: 'primary' as const,
                        onAction: () => router.visit(show.url(user.id)),
                    },
                    ...userRowActions(user, t),
                ]}
            />
        </ResourcePage>
    );
}

function toOption(role: { id: number; name: string }): SelectOption {
    return { value: role.id, label: role.name };
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'users.title'),
            href: index.url(),
            icon: <Users />,
        },
    ],
});
