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
): ResourceRowAction<CategoryRecord>[] {
    return [
        ...(category.can.update
            ? [
                  {
                      key: 'edit',
                      label: 'Edit',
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
                      label: 'Delete',
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: 'Delete category',
                          description: (target: CategoryRecord) =>
                              `Delete the category "${target.name}"? Its posts are kept.`,
                          confirmLabel: 'Delete',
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
    const ability = useAbility();
    const localeByCode = new Map(
        locales.map((locale) => [locale.code, locale]),
    );
    const columns: DataTableColumn<CategoryRecord>[] = [
        { key: 'name', header: 'Name', accessor: 'name' },
        { key: 'slug', header: 'Slug', accessor: 'slug' },
        {
            key: 'locales',
            header: 'Languages',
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
        { key: 'posts_count', header: 'Posts', cell: (row) => row.posts_count },
        {
            key: 'updated_at',
            header: 'Updated',
            cell: (row) => row.updated_at,
            sortable: true,
        },
    ];

    return (
        <ResourcePage title="Categories">
            <ResourceIndexContent<CategoryRecord>
                caption="Categories"
                subtitle={
                    ability('categories.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            New category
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
                emptyState="No categories yet."
                filters={{
                    title: 'Filter categories',
                    description: 'Show only categories whose name matches.',
                    fields: [{ type: 'text', name: 'name', label: 'Name' }],
                }}
                rowActions={rowActions}
            />
        </ResourcePage>
    );
}

Index.layout = {
    breadcrumbs: [{ title: 'Categories', href: index.url(), icon: <Folder /> }],
};
