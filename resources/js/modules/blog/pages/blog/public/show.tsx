import type { ReactNode } from 'react';
import {
    AuthorBox,
    PageHead,
    RichContent,
    SeriesBox,
    ThemeImg,
} from '@/theme/api';
import type { ThemeBlogPostProps } from '@/theme/contract';

/**
 * One post without a theme template. Plain semantic HTML. The body is sanitised on save.
 */
export default function Show({
    page,
    post,
    body,
    labels,
}: ThemeBlogPostProps): ReactNode {
    return (
        <main lang={page.locale}>
            <PageHead page={page} />

            <article>
                <header>
                    <h1>{post.title}</h1>
                    {post.subtitle && <p>{post.subtitle}</p>}
                    <p>
                        <time>{post.published_at}</time> · {post.views_label}
                    </p>
                    {post.cover && (
                        <ThemeImg image={post.cover} loading="eager" />
                    )}
                </header>

                {post.series && <SeriesBox series={post.series} />}

                {body && <RichContent html={body} />}

                {post.author && (
                    <AuthorBox author={post.author} labels={labels} />
                )}
            </article>
        </main>
    );
}
