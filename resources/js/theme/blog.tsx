import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import type {
    ThemeAuthor,
    ThemeBlogLabels,
    ThemeImage,
    ThemePagination,
    ThemePostLink,
    ThemePostSummary,
    ThemeSeries,
    ThemeTermLink,
} from '@/theme/contract';

/** A public image. Width and height reserve its space while it loads. */
export function ThemeImg({
    image,
    className,
    loading = 'lazy',
}: {
    image: ThemeImage;
    className?: string;
    loading?: 'lazy' | 'eager';
}): ReactNode {
    return (
        <img
            className={className}
            src={image.url}
            alt={image.alt}
            width={image.width ?? undefined}
            height={image.height ?? undefined}
            loading={loading}
        />
    );
}

/**
 * The "Part N of M" box with a link to each readable part. Post links never prefetch: a prefetch is a request to the
 * post, so it would count a view the visitor never made.
 */
export function SeriesBox({
    series,
    className,
}: {
    series: ThemeSeries;
    className?: string;
}): ReactNode {
    return (
        <nav className={className} aria-label={series.title}>
            <p>
                <strong>{series.title}</strong> · {series.label}
            </p>
            <ol>
                {series.parts.map((part) => (
                    <li key={part.url}>
                        {part.current ? (
                            <span aria-current="page">{part.title}</span>
                        ) : (
                            <Link href={part.url}>{part.title}</Link>
                        )}
                    </li>
                ))}
            </ol>
        </nav>
    );
}

export function AuthorBox({
    author,
    labels,
    className,
}: {
    author: ThemeAuthor;
    labels: ThemeBlogLabels;
    className?: string;
}): ReactNode {
    return (
        <aside className={className}>
            <h2>{labels.about_author}</h2>
            {author.avatar && <ThemeImg image={author.avatar} />}
            <p>
                <strong>{author.name}</strong>
            </p>
            {author.bio && <p>{author.bio}</p>}
        </aside>
    );
}

/** The posts of one list page, or the empty text. */
export function PostList({
    posts,
    labels,
    className,
}: {
    posts: ThemePostSummary[];
    labels: ThemeBlogLabels;
    className?: string;
}): ReactNode {
    if (posts.length === 0) {
        return <p className={className}>{labels.empty}</p>;
    }

    return (
        <ul className={className}>
            {posts.map((post) => (
                <li key={post.url}>
                    <article>
                        {post.cover && <ThemeImg image={post.cover} />}
                        <h2>
                            <Link href={post.url}>{post.title}</Link>
                        </h2>
                        {post.subtitle && <p>{post.subtitle}</p>}
                        <p>
                            <time>{post.published_at}</time>
                            {post.author_name &&
                                ` · ${labels.by}: ${post.author_name}`}
                        </p>
                        {post.excerpt && <p>{post.excerpt}</p>}
                        <Link href={post.url} aria-hidden tabIndex={-1}>
                            {labels.read_more}
                        </Link>
                    </article>
                </li>
            ))}
        </ul>
    );
}

/** Links to the newer and older list pages. Nothing renders on a single page. */
export function Pagination({
    pagination,
    labels,
    className,
}: {
    pagination: ThemePagination;
    labels: ThemeBlogLabels;
    className?: string;
}): ReactNode {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav className={className} aria-label={pagination.label}>
            {pagination.previous_url && (
                <Link href={pagination.previous_url} rel="prev">
                    {labels.previous}
                </Link>
            )}
            <span>{pagination.label}</span>
            {pagination.next_url && (
                <Link href={pagination.next_url} rel="next">
                    {labels.next}
                </Link>
            )}
        </nav>
    );
}

/** Links to the category or tag lists of a post. Nothing renders when the list is empty. */
export function TermLinks({
    label,
    terms,
    className,
}: {
    label: string;
    terms: ThemeTermLink[];
    className?: string;
}): ReactNode {
    if (terms.length === 0) {
        return null;
    }

    return (
        <nav className={className} aria-label={label}>
            <span>{label}: </span>
            {terms.map((term, index) => (
                <span key={term.url}>
                    {index > 0 && ', '}
                    <Link href={term.url}>{term.name}</Link>
                </span>
            ))}
        </nav>
    );
}

/** The related posts box. Nothing renders when there are none. */
export function RelatedPosts({
    posts,
    labels,
    className,
}: {
    posts: ThemePostSummary[];
    labels: ThemeBlogLabels;
    className?: string;
}): ReactNode {
    if (posts.length === 0) {
        return null;
    }

    return (
        <aside className={className}>
            <h2>{labels.related}</h2>
            <ul>
                {posts.map((post) => (
                    <li key={post.url}>
                        <Link href={post.url}>{post.title}</Link>{' '}
                        <time>{post.published_at}</time>
                    </li>
                ))}
            </ul>
        </aside>
    );
}

/** Links to the older and newer post. Nothing renders when there is neither. */
export function PostNavigation({
    previous,
    next,
    labels,
    className,
}: {
    previous: ThemePostLink | null;
    next: ThemePostLink | null;
    labels: ThemeBlogLabels;
    className?: string;
}): ReactNode {
    if (previous === null && next === null) {
        return null;
    }

    return (
        <nav
            className={className}
            aria-label={`${labels.previous_post} / ${labels.next_post}`}
        >
            {previous && (
                <Link href={previous.url} rel="prev">
                    {`${labels.previous_post}: ${previous.title}`}
                </Link>
            )}
            {next && (
                <Link href={next.url} rel="next">
                    {`${labels.next_post}: ${next.title}`}
                </Link>
            )}
        </nav>
    );
}
