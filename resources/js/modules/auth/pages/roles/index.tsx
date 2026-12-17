import { router } from '@inertiajs/react';
import { Eye, Plus, ShieldCheck } from 'lucide-react';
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
import { roleRowActions } from '@/modules/auth/components/role-row-actions';
import type { RoleRecord } from '@/modules/auth/components/role-row-actions';
import { search as permissionsSearch } from '@/routes/permissions';
import { create, index, show } from '@/routes/roles';

type Props = {
    roles: {
        data: RoleRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        name?: string;
        sort?: string;
        direction?: 'asc' | 'desc';
        permission?: number;
    };
    selectedPermission: { id: number; name: string } | null;
};

function getColumns(t: TranslateFn): DataTableColumn<RoleRecord>[] {
    return [
        { key: 'id', header: t('common.id'), accessor: 'id', sortable: true },
        {
            key: 'name',
            header: t('roles.name'),
            accessor: 'name',
            sortable: true,
        },
        {
            key: 'permissions',
            header: t('roles.permissions'),
            cell: (role) => role.permissions.length,
        },
        {
            key: 'created_at',
            header: t('common.created_at'),
            cell: (role) => role.created_at,
            sortable: true,
        },
    ];
}

export default function Index({ roles, filters, selectedPermission }: Props) {
    const ability = useAbility();
    const t = useTranslations();
    const { loadOptions: loadPermissions } = useSearch<{
        id: number;
        name: string;
    }>({
        route: permissionsSearch,
        toOption: (permission) => ({
            value: permission.id,
            label: permission.name,
        }),
    });

    return (
        <ResourcePage title={t('roles.title')}>
            <ResourceIndexContent<RoleRecord>
                caption={t('roles.title')}
                subtitle={
                    ability('roles.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            {t('roles.new')}
                        </Button>
                    ) : undefined
                }
                indexUrl={index.url()}
                dataKey="roles"
                query={filters}
                pagination={{
                    currentPage: roles.current_page,
                    lastPage: roles.last_page,
                    total: roles.total,
                }}
                rows={roles.data}
                columns={getColumns(t)}
                getRowId={(role) => role.id}
                emptyState={t('roles.empty')}
                filters={{
                    title: t('roles.filter_title'),
                    description: t('roles.filter_description'),
                    fields: [
                        {
                            type: 'searchable',
                            name: 'permission',
                            label: t('roles.permission_filter_label'),
                            placeholder: t(
                                'roles.permission_search_placeholder',
                            ),
                            loadingMessage: t('common.searching'),
                            noOptionsMessage: t('roles.no_permissions_found'),
                            loadOptions: loadPermissions,
                            initialOption: selectedPermission
                                ? toOption(selectedPermission)
                                : null,
                        },
                    ],
                }}
                rowActions={(role) => [
                    {
                        key: 'view',
                        label: t('common.view'),
                        icon: <Eye className="size-4" />,
                        tone: 'primary' as const,
                        onAction: () => router.visit(show.url(role.id)),
                    },
                    ...roleRowActions(role, t),
                ]}
            />
        </ResourcePage>
    );
}

function toOption(permission: { id: number; name: string }): SelectOption {
    return { value: permission.id, label: permission.name };
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'roles.title'),
            href: index.url(),
            icon: <ShieldCheck />,
        },
    ],
});
