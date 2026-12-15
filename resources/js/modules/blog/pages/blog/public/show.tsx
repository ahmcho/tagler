import type { ReactNode } from 'react';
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

                <TermLinks label={labels.categories} terms={post.categories} />
                <TermLinks label={labels.tags} terms={post.tags} />

                {post.author && (
                    <AuthorBox author={post.author} labels={labels} />
                )}

                <PostNavigation
                    previous={post.previous}
                    next={post.next}
                    labels={labels}
                />
                <RelatedPosts posts={post.related} labels={labels} />
            </article>
        </main>
    );
}
