import { router } from '@inertiajs/react';
import { Library, Pencil, Plus, Trash2 } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type {
    ResourceActionOptions,
    ResourceRowAction,
} from '@/components/resource/types';
import { Button } from '@/components/tailgrids/core/button';
import { useAbility } from '@/hooks/use-ability';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
import type { ContentLocaleOption } from '@/modules/pages/components/content-form-fields';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { create, destroy, edit, index } from '@/routes/series';

type SeriesRecord = {
    id: number;
    title: string | null;
    locales: string[];
    posts_count: number;
    updated_at: string | null;
    can: { update: boolean; delete: boolean };
};

type Props = {
    series: {
        data: SeriesRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: { title?: string; sort?: string; direction?: 'asc' | 'desc' };
    locales: ContentLocaleOption[];
};

function rowActions(
    series: SeriesRecord,
    t: TranslateFn,
): ResourceRowAction<SeriesRecord>[] {
    return [
        ...(series.can.update
            ? [
                  {
                      key: 'edit',
                      label: t('common.edit'),
                      icon: <Pencil className="size-4" />,
                      tone: 'success' as const,
                      onAction: () => router.visit(edit.url(series.id)),
                  },
              ]
            : []),
        ...(series.can.delete
            ? [
                  {
                      key: 'delete',
                      label: t('common.delete'),
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: t('series.delete_title'),
                          description: (target: SeriesRecord) =>
                              t('series.delete_description', {
                                  name: target.title ?? '',
                              }),
                          confirmLabel: t('common.delete'),
                          icon: <Trash2 />,
                          tone: 'danger' as const,
                      },
                      onAction: (
                          target: SeriesRecord,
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

export default function Index({ series, filters, locales }: Props) {
    const t = useTranslations();
    const ability = useAbility();
    const localeByCode = new Map(
        locales.map((locale) => [locale.code, locale]),
    );
    const columns: DataTableColumn<SeriesRecord>[] = [
        { key: 'title', header: t('common.title'), accessor: 'title' },
        {
            key: 'locales',
            header: t('common.languages'),
            cell: (row) => (
                <span className="inline-flex items-center gap-2">
                    {row.locales.map((code) => (
                        <LocaleFlag
                            key={code}
                            country={localeByCode.get(code)?.country ?? null}
                            label={localeByCode.get(code)?.name ?? code}
                        />
                    ))}
                </span>
            ),
        },
        {
            key: 'posts_count',
            header: t('series.parts'),
            cell: (row) => row.posts_count,
        },
        {
            key: 'updated_at',
            header: t('common.updated'),
            cell: (row) => row.updated_at,
            sortable: true,
        },
    ];

    return (
        <ResourcePage title={t('series.title')}>
            <ResourceIndexContent<SeriesRecord>
                caption={t('series.title')}
                subtitle={
                    ability('series.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            {t('series.new')}
                        </Button>
                    ) : undefined
                }
                indexUrl={index.url()}
                dataKey="series"
                query={filters}
                pagination={{
                    currentPage: series.current_page,
                    lastPage: series.last_page,
                    total: series.total,
                }}
                rows={series.data}
                columns={columns}
                getRowId={(row) => row.id}
                emptyState={t('series.empty')}
                filters={{
                    title: t('series.filter_title'),
                    description: t('series.filter_description'),
                    fields: [
                        {
                            type: 'text',
                            name: 'title',
                            label: t('common.title'),
                        },
                    ],
                }}
                rowActions={(row) => rowActions(row, t)}
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'series.title'),
            href: index.url(),
            icon: <Library />,
        },
    ],
});
