import { router } from '@inertiajs/react';
import { Download, Languages, Pencil, RotateCcw } from 'lucide-react';
import type { DataTableColumn, DataTableRowId } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { edit, index, reset } from '@/routes/translations';
import { downloadCsv } from '@/utils/download-csv';

type TranslationRecord = {
    id: number;
    lang: string;
    group: string;
    table: string | null;
    key: string;
    value: string | null;
    updated_at: string;
};

type Filters = {
    group?: string;
    key?: string;
    table?: string;
    sort?: string;
    direction?: 'asc' | 'desc';
};

type Props = {
    records: {
        data: TranslationRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    groups: string[];
    tables: string[];
    filters: Filters;
};

const exportColumns: (keyof TranslationRecord & string)[] = [
    'id',
    'lang',
    'group',
    'table',
    'key',
    'value',
    'updated_at',
];

export default function Index({ records, groups, tables, filters }: Props) {
    const t = useTranslations();
    const columns: DataTableColumn<TranslationRecord>[] = [
        { key: 'id', header: 'ID', sortable: true },
        {
            key: 'group',
            header: t('translations.group_column'),
            sortable: true,
        },
        { key: 'key', header: t('translations.key_column'), sortable: true },
        { key: 'value', header: t('translations.value_column') },
        { key: 'updated_at', header: t('common.updated'), sortable: true },
    ];
    const exportSelected = (selectedRowIds: DataTableRowId[]) => {
        downloadCsv(
            'translations.csv',
            records.data.filter((row) => selectedRowIds.includes(row.id)),
            exportColumns,
        );
    };

    return (
        <ResourcePage title={t('translations.title')} heading={false}>
            <ResourceIndexContent<TranslationRecord>
                caption={t('translations.title')}
                indexUrl={index.url()}
                dataKey="records"
                query={filters}
                pagination={{
                    currentPage: records.current_page,
                    lastPage: records.last_page,
                    total: records.total,
                }}
                rows={records.data}
                columns={columns}
                getRowId={(translation) => translation.id}
                emptyState={t('translations.empty')}
                search={{
                    name: 'key',
                    label: t('translations.search_label'),
                    placeholder: t('translations.search_placeholder'),
                }}
                filters={{
                    title: t('translations.filter_title'),
                    description: t('translations.filter_description'),
                    fields: [
                        {
                            type: 'select',
                            name: 'table',
                            label: t('translation.table'),
                            options: tables,
                            allLabel: t('translations.all_tables'),
                        },
                        {
                            type: 'select',
                            name: 'group',
                            label: t('translation.group'),
                            options: groups,
                            allLabel: t('translations.all_groups'),
                        },
                    ],
                }}
                rowActions={(translation) => [
                    {
                        key: 'edit',
                        label: t('common.edit'),
                        icon: <Pencil className="size-4" />,
                        tone: 'success',
                        permission: 'translations.update',
                        onAction: () =>
                            router.visit(
                                edit.url([translation.group, translation.key]),
                            ),
                    },
                ]}
                bulkActions={[
                    {
                        key: 'export',
                        label: t('translations.export_csv'),
                        icon: <Download className="size-4" />,
                        onAction: exportSelected,
                    },
                    {
                        key: 'reset',
                        label: t('translations.reset_to_file'),
                        icon: <RotateCcw className="size-4" />,
                        permission: 'translations.update',
                        confirm: {
                            title: t('translations.reset_title'),
                            description: (ids) =>
                                t('translations.reset_description', {
                                    count: ids.length,
                                }),
                            confirmLabel: t('common.reset'),
                            icon: <RotateCcw />,
                            tone: 'danger',
                        },
                        onAction: (ids, { onFinish }) =>
                            router.post(
                                reset.url(),
                                { ids },
                                { preserveScroll: true, onFinish },
                            ),
                    },
                ]}
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'translations.title'),
            href: index.url(),
            icon: <Languages />,
        },
    ],
});
