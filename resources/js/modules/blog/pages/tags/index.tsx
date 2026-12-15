import { router } from '@inertiajs/react';
import { Tags, Pencil, Plus, Trash2 } from 'lucide-react';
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
import { create, destroy, edit, index } from '@/routes/tags';

type TagRecord = {
    id: number;
    name: string | null;
    slug: string | null;
    locales: string[];
    posts_count: number;
    updated_at: string | null;
    can: { update: boolean; delete: boolean };
};

type Props = {
    tags: {
        data: TagRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: { name?: string; sort?: string; direction?: 'asc' | 'desc' };
    locales: ContentLocaleOption[];
};

function rowActions(tag: TagRecord): ResourceRowAction<TagRecord>[] {
    return [
        ...(tag.can.update
            ? [
                  {
                      key: 'edit',
                      label: 'Edit',
                      icon: <Pencil className="size-4" />,
                      tone: 'success' as const,
                      onAction: () => router.visit(edit.url(tag.id)),
                  },
              ]
            : []),
        ...(tag.can.delete
            ? [
                  {
                      key: 'delete',
                      label: 'Delete',
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: 'Delete tag',
                          description: (target: TagRecord) =>
                              `Delete the tag "${target.name}"? Its posts are kept.`,
                          confirmLabel: 'Delete',
                          icon: <Trash2 />,
                          tone: 'danger' as const,
                      },
                      onAction: (
                          target: TagRecord,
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

export default function Index({ tags, filters, locales }: Props) {
    const ability = useAbility();
    const localeByCode = new Map(
        locales.map((locale) => [locale.code, locale]),
    );
    const columns: DataTableColumn<TagRecord>[] = [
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
        <ResourcePage title="Tags">
            <ResourceIndexContent<TagRecord>
                caption="Tags"
                subtitle={
                    ability('tags.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            New tag
                        </Button>
                    ) : undefined
                }
                indexUrl={index.url()}
                dataKey="tags"
                query={filters}
                pagination={{
                    currentPage: tags.current_page,
                    lastPage: tags.last_page,
                    total: tags.total,
                }}
                rows={tags.data}
                columns={columns}
                getRowId={(row) => row.id}
                emptyState="No tags yet."
                filters={{
                    title: 'Filter tags',
                    description: 'Show only tags whose name matches.',
                    fields: [{ type: 'text', name: 'name', label: 'Name' }],
                }}
                rowActions={rowActions}
            />
        </ResourcePage>
    );
}

Index.layout = {
    breadcrumbs: [{ title: 'Tags', href: index.url(), icon: <Tags /> }],
};
