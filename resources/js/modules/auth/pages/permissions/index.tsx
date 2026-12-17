import { router } from '@inertiajs/react';
import { Eye, KeyRound } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import type { TranslateFn } from '@/hooks/use-translations';
import { index, show } from '@/routes/permissions';

type PermissionRecord = {
    id: number;
    name: string;
    description: string | null;
    guard_name: string;
    created_at: string;
};

type Props = {
    permissions: {
        data: PermissionRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        name?: string;
        description?: string;
        sort?: string;
        direction?: 'asc' | 'desc';
    };
};

function getColumns(t: TranslateFn): DataTableColumn<PermissionRecord>[] {
    return [
        {
            key: 'name',
            header: t('permissions.name'),
            accessor: 'name',
            sortable: true,
            className: 'font-mono text-sm',
        },
        {
            key: 'description',
            header: t('permissions.description'),
            accessor: 'description',
            sortable: true,
        },
        {
            key: 'guard_name',
            header: t('permissions.guard_name'),
            accessor: 'guard_name',
        },
    ];
}

export default function Index({ permissions, filters }: Props) {
    const t = useTranslations();

    return (
        <ResourcePage title={t('permissions.title')}>
            <ResourceIndexContent<PermissionRecord>
                caption={t('permissions.title')}
                indexUrl={index.url()}
                dataKey="permissions"
                query={filters}
                pagination={{
                    currentPage: permissions.current_page,
                    lastPage: permissions.last_page,
                    total: permissions.total,
                }}
                rows={permissions.data}
                columns={getColumns(t)}
                getRowId={(permission) => permission.id}
                emptyState={t('permissions.empty')}
                filters={{
                    title: t('permissions.filter_title'),
                    description: t('permissions.filter_description'),
                    fields: [
                        {
                            type: 'text',
                            name: 'name',
                            label: t('permissions.name'),
                        },
                        {
                            type: 'text',
                            name: 'description',
                            label: t('permissions.description'),
                        },
                    ],
                }}
                rowActions={(permission) => [
                    {
                        key: 'view',
                        label: t('common.view'),
                        icon: <Eye className="size-4" />,
                        tone: 'primary' as const,
                        onAction: () => router.visit(show.url(permission.id)),
                    },
                ]}
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'permissions.title'),
            href: index.url(),
            icon: <KeyRound />,
        },
    ],
});
