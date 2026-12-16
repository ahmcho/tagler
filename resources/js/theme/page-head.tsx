import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import type { ThemePage } from '@/theme/contract';

/**
 * Title and search and sharing tags of a public page. The `head-key` values match the keys the server writes in
 * resources/views/public.blade.php, so the browser keeps one copy of each tag.
 */
export function PageHead({ page }: { page: ThemePage }): ReactNode {
    const { seo, article } = page;
    const image = seo.og_image;

    return (
        <Head title={seo.title}>
            {seo.description && (
                <meta
                    head-key="description"
                    name="description"
                    content={seo.description}
                />
            )}
            {seo.keywords && (
                <meta
                    head-key="keywords"
                    name="keywords"
                    content={seo.keywords}
                />
            )}
            {seo.robots && (
                <meta head-key="robots" name="robots" content={seo.robots} />
            )}
            <meta head-key="og:type" property="og:type" content={seo.og_type} />
            <meta
                head-key="og:locale"
                property="og:locale"
                content={page.og_locale}
            />
            {seo.site_name && (
                <meta
                    head-key="og:site_name"
                    property="og:site_name"
                    content={seo.site_name}
                />
            )}
            <meta
                head-key="og:title"
                property="og:title"
                content={seo.og_title}
            />
            {seo.og_description && (
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={seo.og_description}
                />
            )}
            {image && (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={image.url}
                />
            )}
            {image && (
                <meta
                    head-key="og:image:alt"
                    property="og:image:alt"
                    content={image.alt}
                />
            )}
            {image?.width && image.height && (
                <meta
                    head-key="og:image:width"
                    property="og:image:width"
                    content={String(image.width)}
                />
            )}
            {image?.width && image.height && (
                <meta
                    head-key="og:image:height"
                    property="og:image:height"
                    content={String(image.height)}
                />
            )}
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content={seo.twitter_card}
            />
            <meta
                head-key="twitter:title"
                name="twitter:title"
                content={seo.twitter_title}
            />
            {seo.twitter_description && (
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content={seo.twitter_description}
                />
            )}
            {seo.twitter_image && (
                <meta
                    head-key="twitter:image"
                    name="twitter:image"
                    content={seo.twitter_image}
                />
            )}
            {seo.twitter_site && (
                <meta
                    head-key="twitter:site"
                    name="twitter:site"
                    content={seo.twitter_site}
                />
            )}
            {page.canonical_url && (
                <link
                    head-key="canonical"
                    rel="canonical"
                    href={page.canonical_url}
                />
            )}
            {page.canonical_url && (
                <meta
                    head-key="og:url"
                    property="og:url"
                    content={page.canonical_url}
                />
            )}
            {page.alternates.map((alternate) => (
                <link
                    key={alternate.hreflang}
                    head-key={`alternate:${alternate.hreflang}`}
                    rel="alternate"
                    hrefLang={alternate.hreflang}
                    href={alternate.url}
                />
            ))}
            {page.feed && (
                <link
                    head-key="feed"
                    rel="alternate"
                    type="application/rss+xml"
                    title={page.feed.title}
                    href={page.feed.url}
                />
            )}
            {article && (
                <meta
                    head-key="article:published_time"
                    property="article:published_time"
                    content={article.published_time}
                />
            )}
            {article?.modified_time && (
                <meta
                    head-key="article:modified_time"
                    property="article:modified_time"
                    content={article.modified_time}
                />
            )}
            {article?.author && (
                <meta
                    head-key="article:author"
                    property="article:author"
                    content={article.author}
                />
            )}
            {article?.section && (
                <meta
                    head-key="article:section"
                    property="article:section"
                    content={article.section}
                />
            )}
            {article?.tags.map((tag, index) => (
                <meta
                    key={index}
                    head-key={`article:tag:${index}`}
                    property="article:tag"
                    content={tag}
                />
            ))}
            {page.json_ld && (
                <script
                    head-key="json-ld"
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: JSON.stringify(page.json_ld).replace(
                            /</g,
                            '\\u003c',
                        ),
                    }}
                />
            )}
        </Head>
    );
}
