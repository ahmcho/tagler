import { router, usePage } from '@inertiajs/react';
import { CircleDot, DatabaseZap, FileText, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { DataTableColumn, DataTableRowId } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type { ResourceActionOptions } from '@/components/resource/types';
import {
    Alert,
    AlertContent,
    AlertIndicator,
    AlertTitle,
} from '@/components/tailgrids/core/alert';
import { Button } from '@/components/tailgrids/core/button';
import { useAbility } from '@/hooks/use-ability';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
import { BatchStatusDialog } from '@/modules/pages/components/batch-status-dialog';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import type {
    PageLocaleOption,
    PageStatus,
} from '@/modules/pages/components/page-form';
import { pageRowActions } from '@/modules/pages/components/page-row-actions';
import type { PageRecord } from '@/modules/pages/components/page-row-actions';
import { PageStatusBadge } from '@/modules/pages/components/page-status-badge';
import { clearCache, create, index } from '@/routes/pages';
import { deleteMethod, status as batchStatus } from '@/routes/pages/batch';

type Props = {
    pages: {
        data: PageRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        status?: PageStatus;
        live?: '1' | '0';
        homepage?: '1' | '0';
        publish_date?: string;
        title?: string;
        subtitle?: string;
        slug?: string;
        path?: string;
        sort?: string;
        direction?: 'asc' | 'desc';
    };
    locales: PageLocaleOption[];
    defaultLocale: string;
};

function createColumns(
    localeByCode: Map<string, PageLocaleOption>,
    t: TranslateFn,
): DataTableColumn<PageRecord>[] {
    return [
        {
            key: 'title',
            header: t('common.title'),
            accessor: 'title',
            sortable: true,
        },
        {
            key: 'path',
            header: t('common.path'),
            cell: (page) =>
                page.is_homepage ? '/' : page.path ? `/${page.path}` : '',
        },
        {
            key: 'locales',
            header: t('common.languages'),
            cell: (page) => (
                <span className="inline-flex items-center gap-2">
                    {page.locales.map((code) => {
                        const locale = localeByCode.get(code);

                        return (
                            <LocaleFlag
                                key={code}
                                country={locale?.country ?? null}
                                label={locale?.name ?? code}
                            />
                        );
                    })}
                </span>
            ),
        },
        {
            key: 'status',
            header: t('common.status'),
            cell: (page) => <PageStatusBadge status={page.status} />,
        },
        {
            key: 'live',
            header: t('common.live'),
            cell: (page) => (page.is_live ? t('common.yes') : t('common.no')),
        },
        {
            key: 'homepage',
            header: t('pages.homepage'),
            cell: (page) => (page.is_homepage ? t('common.yes') : ''),
        },
        {
            key: 'updated_at',
            header: t('common.updated'),
            cell: (page) => page.updated_at,
            sortable: true,
        },
    ];
}

/** Errors from row actions (delete, homepage) that the server returns as validation keys. */
const ACTION_ERROR_KEYS = ['delete', 'is_homepage'];

export default function Index({ pages, filters, locales }: Props) {
    const t = useTranslations();
    const ability = useAbility();
    const [statusBatch, setStatusBatch] = useState<{
        ids: DataTableRowId[];
        options: ResourceActionOptions;
    } | null>(null);
    const localeByCode = new Map(
        locales.map((locale) => [locale.code, locale]),
    );
    const columns = createColumns(localeByCode, t);
    const yesNoOptions = [
        { value: '1', label: t('common.yes') },
        { value: '0', label: t('common.no') },
    ];
    const { errors } = usePage<{ errors: Record<string, string | undefined> }>()
        .props;
    const actionErrors = ACTION_ERROR_KEYS.map((key) => errors[key]).filter(
        (message) => typeof message === 'string' && message !== '',
    );

    return (
        <ResourcePage title={t('pages.title')}>
            {actionErrors.map((message) => (
                <Alert key={message} status="error" className="max-w-none">
                    <AlertIndicator />
                    <AlertContent>
                        <AlertTitle>{message}</AlertTitle>
                    </AlertContent>
                </Alert>
            ))}

            <ResourceIndexContent<PageRecord>
                caption={t('pages.title')}
                subtitle={
                    ability('pages.store') || ability('pages.clear-cache') ? (
                        <div className="flex flex-wrap items-center gap-3">
                            {ability('pages.clear-cache') ? (
                                <Button
                                    appearance="outline"
                                    onPress={() =>
                                        router.post(
                                            clearCache.url(),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <DatabaseZap className="size-4" />
                                    {t('common.nav.clear_cache')}
                                </Button>
                            ) : null}
                            {ability('pages.store') ? (
                                <Button
                                    onPress={() => router.visit(create.url())}
                                >
                                    <Plus className="size-4" />
                                    {t('pages.new')}
                                </Button>
                            ) : null}
                        </div>
                    ) : undefined
                }
                indexUrl={index.url()}
                dataKey="pages"
                query={filters}
                pagination={{
                    currentPage: pages.current_page,
                    lastPage: pages.last_page,
                    total: pages.total,
                }}
                rows={pages.data}
                columns={columns}
                getRowId={(page) => page.id}
                emptyState={t('pages.empty')}
                filters={{
                    wide: true,
                    title: t('pages.filter_title'),
                    description: t('pages.filter_description'),
                    fields: [
                        {
                            type: 'select',
                            name: 'status',
                            label: t('common.status'),
                            allLabel: t('common.all_statuses'),
                            options: [
                                { value: 'draft', label: t('common.draft') },
                                {
                                    value: 'published',
                                    label: t('common.published'),
                                },
                                {
                                    value: 'scheduled',
                                    label: t('common.scheduled'),
                                },
                            ],
                        },
                        {
                            type: 'select',
                            name: 'live',
                            label: t('common.live'),
                            allLabel: t('common.any'),
                            options: yesNoOptions,
                        },
                        {
                            type: 'select',
                            name: 'homepage',
                            label: t('pages.homepage'),
                            allLabel: t('common.any'),
                            options: yesNoOptions,
                        },
                        {
                            type: 'daterange',
                            name: 'publish_date',
                            label: t('common.publish_date'),
                        },
                        {
                            type: 'text',
                            name: 'title',
                            label: t('common.title'),
                        },
                        {
                            type: 'text',
                            name: 'subtitle',
                            label: t('common.subtitle'),
                        },
                        { type: 'text', name: 'slug', label: t('common.slug') },
                        { type: 'text', name: 'path', label: t('common.path') },
                    ],
                }}
                rowActions={(page) => pageRowActions(page, t)}
                bulkActions={[
                    {
                        key: 'status',
                        label: t('common.change_status'),
                        icon: <CircleDot className="size-4" />,
                        permission: 'pages.publish',
                        onAction: (ids, options) =>
                            setStatusBatch({ ids, options }),
                    },
                    {
                        key: 'delete',
                        label: t('common.delete'),
                        icon: <Trash2 className="size-4" />,
                        permission: 'pages.destroy',
                        tone: 'danger',
                        confirm: {
                            title: t('pages.batch_delete_title'),
                            description: (ids) =>
                                t('pages.batch_delete_description', {
                                    count: ids.length,
                                }),
                            confirmLabel: t('common.delete'),
                            icon: <Trash2 />,
                            tone: 'danger',
                        },
                        onAction: (ids, { onFinish }) =>
                            router.post(
                                deleteMethod.url(),
                                { ids },
                                { preserveScroll: true, onFinish },
                            ),
                    },
                ]}
            />
            <BatchStatusDialog
                ids={statusBatch?.ids ?? null}
                url={batchStatus.url()}
                description={t('pages.batch_status_description', {
                    count: statusBatch?.ids.length ?? 0,
                })}
                helpText={t('pages.status_help')}
                onClose={() => setStatusBatch(null)}
                onSaved={() => statusBatch?.options.onFinish()}
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'pages.title'),
            href: index.url(),
            icon: <FileText />,
        },
    ],
});
