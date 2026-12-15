import { router } from '@inertiajs/react';
import { Newspaper, Plus } from 'lucide-react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type { SelectOption } from '@/components/searchable-list';
import { Button } from '@/components/tailgrids/core/button';
import { useAbility } from '@/hooks/use-ability';
import { useSearch } from '@/hooks/use-search';
import { postRowActions } from '@/modules/blog/components/post-row-actions';
import type { PostRecord } from '@/modules/blog/components/post-row-actions';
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
): DataTableColumn<PostRecord>[] {
    return [
        { key: 'title', header: 'Title', accessor: 'title', sortable: true },
        {
            key: 'locales',
            header: 'Languages',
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
            header: 'Status',
            cell: (post) => <PageStatusBadge status={post.status} />,
        },
        {
            key: 'live',
            header: 'Live',
            cell: (post) => (post.is_live ? 'Yes' : 'No'),
        },
        { key: 'author', header: 'Author', cell: (post) => post.author ?? '' },
        {
            key: 'series',
            header: 'Series',
            cell: (post) =>
                post.series ? `${post.series} · ${post.series_position}` : '',
        },
        {
            key: 'view_count',
            header: 'Views',
            cell: (post) => post.view_count,
            sortable: true,
        },
        {
            key: 'publish_date',
            header: 'Publish date',
            cell: (post) => post.publish_date ?? '',
            sortable: true,
        },
        {
            key: 'updated_at',
            header: 'Updated',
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
    const ability = useAbility();
    const authors = useSearch<SearchItem>({ route: authorsSearch, toOption });
    const series = useSearch<SearchItem>({ route: seriesSearch, toOption });
    const categories = useSearch<SearchItem>({
        route: categoriesSearch,
        toOption,
    });
    const tags = useSearch<SearchItem>({ route: tagsSearch, toOption });
    const columns = createColumns(
        new Map(locales.map((locale) => [locale.code, locale])),
    );

    return (
        <ResourcePage title="Posts">
            <ResourceIndexContent<PostRecord>
                caption="Posts"
                subtitle={
                    ability('blog.store') ? (
                        <Button onPress={() => router.visit(create.url())}>
                            <Plus className="size-4" />
                            New post
                        </Button>
                    ) : undefined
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
                emptyState="No posts yet."
                filters={{
                    wide: true,
                    title: 'Filter posts',
                    description: 'Show only posts that match these values.',
                    fields: [
                        {
                            type: 'select',
                            name: 'status',
                            label: 'Status',
                            allLabel: 'All statuses',
                            options: [
                                { value: 'draft', label: 'Draft' },
                                { value: 'published', label: 'Published' },
                                { value: 'scheduled', label: 'Scheduled' },
                            ],
                        },
                        {
                            type: 'select',
                            name: 'live',
                            label: 'Live',
                            allLabel: 'Any',
                            options: [
                                { value: '1', label: 'Yes' },
                                { value: '0', label: 'No' },
                            ],
                        },
                        { type: 'text', name: 'title', label: 'Title' },
                        {
                            type: 'searchable',
                            name: 'author_id',
                            label: 'Author',
                            placeholder: 'Search users',
                            loadingMessage: 'Loading users…',
                            noOptionsMessage: 'No users found',
                            loadOptions: authors.loadOptions,
                            initialOption: selectedAuthor,
                        },
                        {
                            type: 'searchable',
                            name: 'series_id',
                            label: 'Series',
                            placeholder: 'Search series',
                            loadingMessage: 'Loading series…',
                            noOptionsMessage: 'No series found',
                            loadOptions: series.loadOptions,
                            initialOption: selectedSeries,
                        },
                        {
                            type: 'searchable',
                            name: 'category_id',
                            label: 'Category',
                            placeholder: 'Search categories',
                            loadingMessage: 'Loading categories…',
                            noOptionsMessage: 'No categories found',
                            loadOptions: categories.loadOptions,
                            initialOption: selectedCategory,
                        },
                        {
                            type: 'searchable',
                            name: 'tag_id',
                            label: 'Tag',
                            placeholder: 'Search tags',
                            loadingMessage: 'Loading tags…',
                            noOptionsMessage: 'No tags found',
                            loadOptions: tags.loadOptions,
                            initialOption: selectedTag,
                        },
                    ],
                }}
                rowActions={(post) => postRowActions(post)}
            />
        </ResourcePage>
    );
}

Index.layout = {
    breadcrumbs: [{ title: 'Posts', href: index.url(), icon: <Newspaper /> }],
};
