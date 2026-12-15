import type { CSSProperties, ReactNode } from 'react';

import { PageHead, Pagination, PostList } from '@/theme/api';
import type { ThemeBlogIndexProps } from '@/theme/contract';

/**
 * The blog list of the default theme.
 */
export default function BlogIndex({
    page,
    theme,
    posts,
    pagination,
    labels,
}: ThemeBlogIndexProps): ReactNode {
    return (
        <main
            className="theme-default"
            lang={page.locale}
            style={theme.tokens as CSSProperties}
        >
            <PageHead page={page} />

            <header className="theme-default__header">
                <h1>{page.title}</h1>
            </header>

            <div className="theme-default__body">
                <PostList
                    className="theme-default__posts"
                    posts={posts}
                    labels={labels}
                />
                <Pagination
                    className="theme-default__pagination"
                    pagination={pagination}
                    labels={labels}
                />
            </div>
        </main>
    );
}
