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
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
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

function rowActions(
    tag: TagRecord,
    t: TranslateFn,
): ResourceRowAction<TagRecord>[] {
    return [
        ...(tag.can.update
            ? [
                  {
                      key: 'edit',
                      label: t('common.edit'),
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
                      label: t('common.delete'),
                      icon: <Trash2 className="size-4" />,
                      tone: 'danger' as const,
                      confirm: {
                          title: t('tags.delete_title'),
                          description: (target: TagRecord) =>
                              t('tags.delete_description', {
                                  name: target.name ?? '',
                              }),
                          confirmLabel: t('common.delete'),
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
    const t = useTranslations();
    const ability = useAbility();
    const localeByCode = new Map(
        locales.map((locale) => [locale.code, locale]),
    );
    const columns: DataTableColumn<TagRecord>[] = [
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
        <ResourcePage title={t('tags.title')}>
            <ResourceIndexContent<TagRecord>
                caption={t('tags.title')}
                subtitle={
                    ability('tags.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            {t('tags.new')}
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
                emptyState={t('tags.empty')}
                filters={{
                    title: t('tags.filter_title'),
                    description: t('tags.filter_description'),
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
            title: translate(page.translations, 'tags.title'),
            href: index.url(),
            icon: <Tags />,
        },
    ],
});
