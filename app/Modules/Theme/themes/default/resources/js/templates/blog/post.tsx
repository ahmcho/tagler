import type { CSSProperties, ReactNode } from 'react';

import {
    AuthorBox,
    PageHead,
    RichContent,
    SeriesBox,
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

                    {post.author && (
                        <AuthorBox
                            className="theme-default__box theme-default__author"
                            author={post.author}
                            labels={labels}
                        />
                    )}
                </div>
            </article>
        </main>
    );
}
