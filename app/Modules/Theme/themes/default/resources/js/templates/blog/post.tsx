import type { CSSProperties, ReactNode } from 'react';

import {
    AuthorBox,
    PageHead,
    PostNavigation,
    RelatedPosts,
    RichContent,
    SeriesBox,
    TermLinks,
    ThemeImg,
} from '@/theme/api';
import type { ThemeBlogPostProps } from '@/theme/contract';

/**
 * One post in the default theme.
 */
export default function BlogPost({
    page,
    theme,
    post,
    body,
    labels,
}: ThemeBlogPostProps): ReactNode {
    return (
        <main
            className="theme-default"
            lang={page.locale}
            style={theme.tokens as CSSProperties}
        >
            <PageHead page={page} />

            <article>
                <header className="theme-default__header">
                    <h1>{post.title}</h1>
                    {post.subtitle && <p>{post.subtitle}</p>}
                    <p className="theme-default__meta">
                        <time>{post.published_at}</time>
                        {post.author && ` · ${labels.by}: ${post.author.name}`}
                        {` · ${post.views_label}`}
                    </p>
                    {post.cover && (
                        <ThemeImg
                            className="theme-default__cover"
                            image={post.cover}
                            loading="eager"
                        />
                    )}
                </header>

                <div className="theme-default__body">
                    {post.series && (
                        <SeriesBox
                            className="theme-default__box"
                            series={post.series}
                        />
                    )}

                    {body && <RichContent html={body} />}

                    <div className="theme-default__terms">
                        <TermLinks
                            label={labels.categories}
                            terms={post.categories}
                        />
                        <TermLinks label={labels.tags} terms={post.tags} />
                    </div>

                    {post.author && (
                        <AuthorBox
                            className="theme-default__box theme-default__author"
                            author={post.author}
                            labels={labels}
                        />
                    )}

                    <PostNavigation
                        className="theme-default__pagination"
                        previous={post.previous}
                        next={post.next}
                        labels={labels}
                    />

                    <RelatedPosts
                        className="theme-default__box theme-default__related"
                        posts={post.related}
                        labels={labels}
                    />
                </div>
            </article>
        </main>
    );
}
