import { Link, router } from '@inertiajs/react';
import { Bell, Copy, Eye, Pencil, Plus, Trash2 } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type {
    ResourceActionOptions,
    ResourceQuery,
    ResourceRowAction,
} from '@/components/resource/types';
import { Button } from '@/components/tailgrids/core/button';
import { useAbility } from '@/hooks/use-ability';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
import { NotificationStatusBadge } from '@/modules/notifications/components/notification-status-badge';
import type { NotificationRecord } from '@/modules/notifications/types';
import {
    create,
    destroy,
    duplicate,
    edit,
    index,
    show,
} from '@/routes/notifications';
import { NotificationStatusEnum } from '@/types/generated';

type Props = {
    notifications: {
        data: NotificationRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: ResourceQuery;
};

function rowActions(
    row: NotificationRecord,
    canCreate: boolean,
    t: TranslateFn,
): ResourceRowAction<NotificationRecord>[] {
    return [
        {
            key: 'show',
            label: t('common.details'),
            icon: <Eye className="size-4" />,
            onAction: () => router.visit(show.url(row.id)),
        },
        ...(row.can.update
            ? [
                  {
                      key: 'edit',
                      label: t('common.edit'),
                      icon: <Pencil className="size-4" />,
                      onAction: () => router.visit(edit.url(row.id)),
                  },
              ]
            : []),
        ...(canCreate
            ? [
                  {
                      key: 'duplicate',
                      label: t('notifications.duplicate'),
                      icon: <Copy className="size-4" />,
                      onAction: () => router.post(duplicate.url(row.id)),
                  },
              ]
            : []),
        ...(row.can.delete
            ? [
                  {
                      key: 'delete',
                      label: t('common.delete'),
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: t('notifications.delete_title'),
                          description: (target: NotificationRecord) =>
                              t('notifications.delete_description', {
                                  name: target.title,
                              }),
                          confirmLabel: t('common.delete'),
                          icon: <Trash2 />,
                          tone: 'danger' as const,
                      },
                      onAction: (
                          target: NotificationRecord,
                          options: ResourceActionOptions,
                      ) =>
                          router.delete(destroy.url(target.id), {
                              preserveScroll: true,
                              onFinish: options.onFinish,
                          }),
                  },
              ]
            : []),
    ];
}

export default function Index({ notifications, filters }: Props) {
    const t = useTranslations();
    const canCreate = useAbility()('notifications.store');
    const columns: DataTableColumn<NotificationRecord>[] = [
        {
            key: 'title',
            header: t('notifications.title_field'),
            sortable: true,
            cell: (row) => (
                <Link
                    href={show.url(row.id)}
                    className="font-medium text-title-50 hover:underline"
                >
                    {row.title}
                </Link>
            ),
        },
        {
            key: 'channels',
            header: t('notifications.channels'),
            cell: (row) =>
                row.channels
                    .map((channel) =>
                        t(`notifications.channel_names.${channel}`),
                    )
                    .join(', '),
        },
        {
            key: 'status',
            header: t('common.status'),
            sortable: true,
            cell: (row) => <NotificationStatusBadge status={row.status} />,
        },
        {
            key: 'progress',
            header: t('notifications.progress'),
            cell: (row) =>
                row.deliveries_count > 0 && (
                    <span className="flex flex-col">
                        <span>
                            {row.sent_count} / {row.deliveries_count}
                        </span>
                        {row.failed_count > 0 && (
                            <span className="text-xs text-input-error">
                                {t('notifications.failed_count', {
                                    count: row.failed_count,
                                })}
                            </span>
                        )}
                    </span>
                ),
        },
        {
            key: 'scheduled_at',
            header: t('notifications.scheduled_at'),
            sortable: true,
            cell: (row) => row.scheduled_at,
        },
        {
            key: 'created_at',
            header: t('common.created_at'),
            sortable: true,
            cell: (row) => row.created_at,
        },
    ];

    return (
        <ResourcePage
            title={t('notifications.title')}
            actions={
                canCreate ? (
                    <Button onPress={() => router.visit(create.url())}>
                        <Plus />
                        {t('notifications.new')}
                    </Button>
                ) : undefined
            }
        >
            <ResourceIndexContent<NotificationRecord>
                caption={t('notifications.title')}
                indexUrl={index.url()}
                dataKey="notifications"
                query={filters}
                pagination={{
                    currentPage: notifications.current_page,
                    lastPage: notifications.last_page,
                    total: notifications.total,
                }}
                rows={notifications.data}
                columns={columns}
                getRowId={(row) => row.id}
                emptyState={t('notifications.empty')}
                search={{
                    name: 'search',
                    label: t('common.search'),
                    placeholder: t('notifications.search_placeholder'),
                }}
                filters={{
                    title: t('notifications.filter_title'),
                    description: t('notifications.filter_description'),
                    fields: [
                        {
                            type: 'select',
                            name: 'status',
                            label: t('common.status'),
                            allLabel: t('common.all_statuses'),
                            options: Object.values(NotificationStatusEnum).map(
                                (value) => ({
                                    value,
                                    label: t(`notifications.statuses.${value}`),
                                }),
                            ),
                        },
                    ],
                }}
                rowActions={(row) => rowActions(row, canCreate, t)}
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'notifications.title'),
            href: index.url(),
            icon: <Bell />,
        },
    ],
});
