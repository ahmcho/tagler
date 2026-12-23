import { router } from '@inertiajs/react';
import { CircleDot, Newspaper, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { DataTableColumn, DataTableRowId } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type { ResourceActionOptions } from '@/components/resource/types';
import type { SelectOption } from '@/components/searchable-list';
import { Button } from '@/components/tailgrids/core/button';
import { useAbility } from '@/hooks/use-ability';
import { useSearch } from '@/hooks/use-search';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { TranslateFn, Translations } from '@/hooks/use-translations';
import { BlogImportButton } from '@/modules/blog/components/blog-import-dialog';
import { postRowActions } from '@/modules/blog/components/post-row-actions';
import type { PostRecord } from '@/modules/blog/components/post-row-actions';
import { BatchStatusDialog } from '@/modules/pages/components/batch-status-dialog';
import type {
    ContentLocaleOption,
    ContentStatus,
} from '@/modules/pages/components/content-form-fields';
import { LocaleFlag } from '@/modules/pages/components/locale-flag';
import { PageStatusBadge } from '@/modules/pages/components/page-status-badge';
import {
    authorsSearch,
    categoriesSearch,
    create,
    index,
    seriesSearch,
    tagsSearch,
} from '@/routes/posts';
import { deleteMethod, status as batchStatus } from '@/routes/posts/batch';

type Props = {
    posts: {
        data: PostRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        status?: ContentStatus;
        live?: '1' | '0';
        title?: string;
        author_id?: string;
        series_id?: string;
        category_id?: string;
        tag_id?: string;
        sort?: string;
        direction?: 'asc' | 'desc';
    };
    locales: ContentLocaleOption[];
    selectedAuthor: SelectOption | null;
    selectedSeries: SelectOption | null;
    selectedCategory: SelectOption | null;
    selectedTag: SelectOption | null;
};

type SearchItem = { id: number; name: string };

const toOption = (item: SearchItem) => ({ value: item.id, label: item.name });

function createColumns(
    localeByCode: Map<string, ContentLocaleOption>,
    t: TranslateFn,
): DataTableColumn<PostRecord>[] {
    return [
        {
            key: 'title',
            header: t('common.title'),
            accessor: 'title',
            sortable: true,
        },
        {
            key: 'locales',
            header: t('common.languages'),
            cell: (post) => (
                <span className="inline-flex items-center gap-2">
                    {post.locales.map((code) => (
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
            key: 'status',
            header: t('common.status'),
            cell: (post) => <PageStatusBadge status={post.status} />,
        },
        {
            key: 'live',
            header: t('common.live'),
            cell: (post) => (post.is_live ? t('common.yes') : t('common.no')),
        },
        {
            key: 'author',
            header: t('posts.author'),
            cell: (post) => post.author ?? '',
        },
        {
            key: 'series',
            header: t('series.title'),
            cell: (post) =>
                post.series ? `${post.series} · ${post.series_position}` : '',
        },
        {
            key: 'view_count',
            header: t('posts.views'),
            cell: (post) => post.view_count,
            sortable: true,
        },
        {
            key: 'publish_date',
            header: t('common.publish_date'),
            cell: (post) => post.publish_date ?? '',
            sortable: true,
        },
        {
            key: 'updated_at',
            header: t('common.updated'),
            cell: (post) => post.updated_at,
            sortable: true,
        },
    ];
}

export default function Index({
    posts,
    filters,
    locales,
    selectedAuthor,
    selectedSeries,
    selectedCategory,
    selectedTag,
}: Props) {
    const t = useTranslations();
    const ability = useAbility();
    const authors = useSearch<SearchItem>({ route: authorsSearch, toOption });
    const series = useSearch<SearchItem>({ route: seriesSearch, toOption });
    const categories = useSearch<SearchItem>({
        route: categoriesSearch,
        toOption,
    });
    const tags = useSearch<SearchItem>({ route: tagsSearch, toOption });
    const [statusBatch, setStatusBatch] = useState<{
        ids: DataTableRowId[];
        options: ResourceActionOptions;
    } | null>(null);
    const columns = createColumns(
        new Map(locales.map((locale) => [locale.code, locale])),
        t,
    );
    const searchMessages = {
        placeholder: t('common.search_placeholder'),
        loadingMessage: t('common.searching'),
        noOptionsMessage: t('common.no_options'),
    };

    return (
        <ResourcePage title={t('posts.title')}>
            <ResourceIndexContent<PostRecord>
                caption={t('posts.title')}
                subtitle={
                    ability('blog.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            {t('posts.new')}
                        </Button>
                    ) : undefined
                }
                toolbarActions={
                    ability('blog.import') ? <BlogImportButton /> : undefined
                }
                indexUrl={index.url()}
                dataKey="posts"
                query={filters}
                pagination={{
                    currentPage: posts.current_page,
                    lastPage: posts.last_page,
                    total: posts.total,
                }}
                rows={posts.data}
                columns={columns}
                getRowId={(post) => post.id}
                emptyState={t('posts.empty')}
                filters={{
                    wide: true,
                    title: t('posts.filter_title'),
                    description: t('posts.filter_description'),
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
                            options: [
                                { value: '1', label: t('common.yes') },
                                { value: '0', label: t('common.no') },
                            ],
                        },
                        {
                            type: 'text',
                            name: 'title',
                            label: t('common.title'),
                        },
                        {
                            type: 'searchable',
                            name: 'author_id',
                            label: t('posts.author'),
                            ...searchMessages,
                            loadOptions: authors.loadOptions,
                            initialOption: selectedAuthor,
                        },
                        {
                            type: 'searchable',
                            name: 'series_id',
                            label: t('series.title'),
                            ...searchMessages,
                            loadOptions: series.loadOptions,
                            initialOption: selectedSeries,
                        },
                        {
                            type: 'searchable',
                            name: 'category_id',
                            label: t('posts.category'),
                            ...searchMessages,
                            loadOptions: categories.loadOptions,
                            initialOption: selectedCategory,
                        },
                        {
                            type: 'searchable',
                            name: 'tag_id',
                            label: t('posts.tag'),
                            ...searchMessages,
                            loadOptions: tags.loadOptions,
                            initialOption: selectedTag,
                        },
                    ],
                }}
                rowActions={(post) => postRowActions(post, t)}
                bulkActions={[
                    {
                        key: 'status',
                        label: t('common.change_status'),
                        icon: <CircleDot className="size-4" />,
                        permission: 'blog.publish',
                        onAction: (ids, options) =>
                            setStatusBatch({ ids, options }),
                    },
                    {
                        key: 'delete',
                        label: t('common.delete'),
                        icon: <Trash2 className="size-4" />,
                        permission: 'blog.destroy',
                        tone: 'danger',
                        confirm: {
                            title: t('posts.batch_delete_title'),
                            description: (ids) =>
                                t('posts.batch_delete_description', {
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
                description={t('posts.batch_status_description', {
                    count: statusBatch?.ids.length ?? 0,
                })}
                helpText={t('posts.status_help')}
                onClose={() => setStatusBatch(null)}
                onSaved={() => statusBatch?.options.onFinish()}
            />
        </ResourcePage>
    );
}

Index.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'posts.title'),
            href: index.url(),
            icon: <Newspaper />,
        },
    ],
});
