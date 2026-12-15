import type { ReactNode } from 'react';
import { PageHead, Pagination, PostList } from '@/theme/api';
import type { ThemeBlogIndexProps } from '@/theme/contract';

/**
 * The blog list without a theme template. Plain semantic HTML.
 */
export default function Index({
    page,
    posts,
    pagination,
    labels,
}: ThemeBlogIndexProps): ReactNode {
    return (
        <main lang={page.locale}>
            <PageHead page={page} />

            <header>
                <h1>{page.title}</h1>
            </header>

            <PostList posts={posts} labels={labels} />
            <Pagination pagination={pagination} labels={labels} />
        </main>
    );
}
