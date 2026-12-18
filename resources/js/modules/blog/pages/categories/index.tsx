import { router } from '@inertiajs/react';
import { Folder, Pencil, Plus, Trash2 } from 'lucide-react';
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
import { create, destroy, edit, index } from '@/routes/categories';

type CategoryRecord = {
    id: number;
    name: string | null;
    slug: string | null;
    locales: string[];
    posts_count: number;
    updated_at: string | null;
    can: { update: boolean; delete: boolean };
};

type Props = {
    categories: {
        data: CategoryRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: { name?: string; sort?: string; direction?: 'asc' | 'desc' };
    locales: ContentLocaleOption[];
};

function rowActions(
    category: CategoryRecord,
    t: TranslateFn,
): ResourceRowAction<CategoryRecord>[] {
    return [
        ...(category.can.update
            ? [
                  {
                      key: 'edit',
                      label: t('common.edit'),
                      icon: <Pencil className="size-4" />,
                      tone: 'success' as const,
                      onAction: () => router.visit(edit.url(category.id)),
                  },
              ]
            : []),
        ...(category.can.delete
            ? [
                  {
                      key: 'delete',
                      label: t('common.delete'),
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: t('categories.delete_title'),
                          description: (target: CategoryRecord) =>
                              t('categories.delete_description', {
                                  name: target.name ?? '',
                              }),
                          confirmLabel: t('common.delete'),
                          icon: <Trash2 />,
                          tone: 'danger' as const,
                      },
                      onAction: (
                          target: CategoryRecord,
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

export default function Index({ categories, filters, locales }: Props) {
    const t = useTranslations();
    const ability = useAbility();
    const localeByCode = new Map(
        locales.map((locale) => [locale.code, locale]),
    );
    const columns: DataTableColumn<CategoryRecord>[] = [
        { key: 'name', header: t('common.name'), accessor: 'name' },
        { key: 'slug', header: t('common.slug'), accessor: 'slug' },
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
            header: t('posts.title'),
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
        <ResourcePage title={t('categories.title')}>
            <ResourceIndexContent<CategoryRecord>
                caption={t('categories.title')}
                subtitle={
                    ability('categories.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            {t('categories.new')}
                        </Button>
                    ) : undefined
                }
                indexUrl={index.url()}
                dataKey="categories"
                query={filters}
                pagination={{
                    currentPage: categories.current_page,
                    lastPage: categories.last_page,
                    total: categories.total,
                }}
                rows={categories.data}
                columns={columns}
                getRowId={(row) => row.id}
                emptyState={t('categories.empty')}
                filters={{
                    title: t('categories.filter_title'),
                    description: t('categories.filter_description'),
                    fields: [
                        {
                            type: 'text',
                            name: 'name',
                            label: t('common.name'),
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
            title: translate(page.translations, 'categories.title'),
            href: index.url(),
            icon: <Folder />,
        },
    ],
});
