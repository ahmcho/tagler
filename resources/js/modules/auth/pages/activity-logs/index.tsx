import { router } from '@inertiajs/react';
import { Eye, History } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import type { TranslateFn } from '@/hooks/use-translations';
import { activityEventLabel } from '@/modules/auth/components/activity-log-action';
import { index, show } from '@/routes/activity-logs';

type ActivityLogRecord = {
    id: string;
    event: string | null;
    description: string | null;
    subject_type: string | null;
    subject_id: number | null;
    causer: string | null;
    causer_id: number | null;
    ip_address: string | null;
    changes: {
        attributes?: Record<string, unknown>;
        old?: Record<string, unknown>;
    };
    created_at: string;
};

type Filters = {
    event?: string;
    subject_type?: string;
    subject_id?: number;
    causer_id?: number;
    sort?: string;
    direction?: 'asc' | 'desc';
};

type Props = {
    records: {
        data: ActivityLogRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: Filters;
};

const EVENTS = ['created', 'updated', 'deleted'];

function getColumns(t: TranslateFn): DataTableColumn<ActivityLogRecord>[] {
    return [
        {
            key: 'created_at',
            header: t('activity_logs.date'),
            cell: (log) => log.created_at,
            sortable: true,
        },
        {
            key: 'event',
            header: t('activity_logs.event'),
            cell: (log) => activityEventLabel(t, log.event),
            sortable: true,
        },
        {
            key: 'subject_type',
            header: t('activity_logs.subject_type'),
            accessor: 'subject_type',
            sortable: true,
        },
        {
            key: 'subject_id',
            header: t('activity_logs.subject_id'),
            accessor: 'subject_id',
        },
        {
            key: 'causer',
            header: t('activity_logs.causer'),
            accessor: 'causer',
        },
        {
            key: 'ip_address',
            header: t('activity_logs.ip_address'),
            accessor: 'ip_address',
        },
        {
            key: 'changes',
            header: t('activity_logs.changes'),
            cell: (log) => {
                const attributes = Object.entries(log.changes.attributes ?? {});

                if (attributes.length === 0) {
                    return '—';
                }

                return attributes
                    .map(([name, value]) => {
                        const previous = log.changes.old?.[name];

                        return previous === undefined
                            ? `${name}: ${String(value)}`
                            : `${name}: ${String(previous)} → ${String(value)}`;
                    })
                    .join('; ');
            },
        },
    ];
}

export default function Index({ records, filters }: Props) {
    const t = useTranslations();

    return (
        <ResourcePage title={t('activity_logs.title')}>
            <ResourceIndexContent<ActivityLogRecord>
                caption={t('activity_logs.title')}
                indexUrl={index.url()}
                dataKey="records"
                query={filters}
                defaultSortDirection="desc"
                pagination={{
                    currentPage: records.current_page,
                    lastPage: records.last_page,
                    total: records.total,
                }}
                rows={records.data}
                columns={getColumns(t)}
                getRowId={(log) => log.id}
                rowActions={(log) => [
                    {
                        key: 'view',
                        label: t('common.view'),
                        icon: <Eye className="size-4" />,
                        tone: 'primary' as const,
                        onAction: () => router.visit(show.url(log.id)),
                    },
                ]}
                emptyState={t('activity_logs.empty')}
                filters={{
                    title: t('activity_logs.filter_title'),
                    description: t('activity_logs.filter_description'),
                    fields: [
                        {
                            type: 'select',
                            name: 'event',
                            label: t('activity_logs.event'),
                            options: EVENTS.map((event) => ({
                                value: event,
                                label: activityEventLabel(t, event),
                            })),
                            allLabel: t('activity_logs.all_events'),
                        },
                        {
                            type: 'text',
                            name: 'subject_type',
                            label: t('activity_logs.model_class'),
                        },
                        {
                            type: 'text',
                            name: 'subject_id',
                            label: t('activity_logs.subject_id'),
                            inputMode: 'numeric',
                        },
                    ],
                }}
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'activity_logs.title'),
            href: index.url(),
            icon: <History />,
        },
    ],
});
