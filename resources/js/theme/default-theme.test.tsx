import { readFileSync } from 'node:fs';
import { createElement } from 'react';
import type { ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';

import { TwitterCardEnum } from '@/types/generated';

import { templates } from '../../../app/Modules/Theme/themes/default/resources/js/index';

// Head needs an Inertia app. The test renders its children in place, so the meta tags show in the markup.
vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => children ?? null,
    Link: ({ href, children }: { href: string; children?: ReactNode }) => (
        <a href={href}>{children}</a>
    ),
}));

type Manifest = {
    templates: Record<string, string>;
};

const manifest = JSON.parse(
    readFileSync(
        new URL(
            '../../../app/Modules/Theme/themes/default/theme.json',
            import.meta.url,
        ),
        'utf8',
    ),
) as Manifest;

const page = {
    locale: 'en',
    title: 'Welcome',
    subtitle: 'Hello there',
    path: '',
    layout: null,
    seo: {
        title: 'Welcome',
        description: null,
        keywords: null,
        robots: null,
        og_type: 'website',
        og_title: 'Welcome',
        og_description: null,
        og_image: null,
        twitter_card: TwitterCardEnum.Summary,
        twitter_title: 'Welcome',
        twitter_description: null,
        twitter_image: null,
        twitter_site: null,
        site_name: 'Tagler',
        verification: {},
    },
    canonical_url: null,
    alternates: [],
    og_locale: 'en_GB',
};

describe('default theme', () => {
    it('exports exactly the template keys its manifest declares', () => {
        expect(Object.keys(templates).sort()).toEqual(
            Object.keys(manifest.templates).sort(),
        );
    });

    it('renders the home template with the title and subtitle', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page,
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('class="theme-default"');
        expect(html).toContain('<h1>Welcome</h1>');
        expect(html).toContain('<p>Hello there</p>');
    });

    it('renders the description and Open Graph meta tags when the page has an SEO description', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page: {
                    ...page,
                    seo: {
                        ...page.seo,
                        title: 'Welcome SEO',
                        og_title: 'Welcome SEO',
                        description: 'A short summary',
                        og_description: 'A short summary',
                    },
                },
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('name="description" content="A short summary"');
        expect(html).toContain('property="og:type" content="website"');
        expect(html).toContain('property="og:title" content="Welcome SEO"');
        expect(html).toContain(
            'property="og:description" content="A short summary"',
        );
    });

    it('renders the Open Graph title but no description tags when the page has no SEO description', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page,
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('property="og:title" content="Welcome"');
        expect(html).not.toContain('name="description"');
        expect(html).not.toContain('og:description');
        expect(html).not.toContain('rel="canonical"');
    });

    it('renders robots, the image tags and the large X card when the page has them', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page: {
                    ...page,
                    seo: {
                        ...page.seo,
                        robots: 'noindex, nofollow',
                        og_image: {
                            url: 'https://example.test/media/a',
                            alt: 'A lake',
                            width: 1200,
                            height: 630,
                        },
                        keywords: 'lakes, maps',
                        twitter_card: TwitterCardEnum.SummaryLargeImage,
                        twitter_title: 'X title',
                        twitter_description: 'X text',
                        twitter_image: 'https://example.test/media/b',
                        twitter_site: '@tagler',
                    },
                },
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('name="robots" content="noindex, nofollow"');
        expect(html).toContain('property="og:site_name" content="Tagler"');
        expect(html).toContain(
            'property="og:image" content="https://example.test/media/a"',
        );
        expect(html).toContain('property="og:image:alt" content="A lake"');
        expect(html).toContain('property="og:image:width" content="1200"');
        expect(html).toContain('property="og:image:height" content="630"');
        expect(html).toContain(
            'name="twitter:card" content="summary_large_image"',
        );
        expect(html).toContain(
            'name="twitter:image" content="https://example.test/media/b"',
        );
        expect(html).toContain('name="twitter:site" content="@tagler"');
        expect(html).toContain('name="keywords" content="lakes, maps"');
        expect(html).toContain('name="twitter:title" content="X title"');
        expect(html).toContain('name="twitter:description" content="X text"');
    });

    it('renders the small X card and no robots or image tags by default', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page,
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('name="twitter:card" content="summary"');
        expect(html).not.toContain('name="robots"');
        expect(html).not.toContain('og:image');
        expect(html).not.toContain('twitter:image');
        expect(html).not.toContain('twitter:site');
        expect(html).not.toContain('name="keywords"');
        expect(html).toContain('name="twitter:title" content="Welcome"');
        expect(html).not.toContain('twitter:description');
    });

    it('renders the Open Graph locale', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page,
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('property="og:locale" content="en_GB"');
    });

    it('renders the canonical link and og:url when the page has a canonical address', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page: {
                    ...page,
                    canonical_url: 'https://example.test/en/about',
                },
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain(
            'rel="canonical" href="https://example.test/en/about"',
        );
        expect(html).toContain(
            'property="og:url" content="https://example.test/en/about"',
        );
    });

    it('renders one hreflang link per alternate', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page: {
                    ...page,
                    alternates: [
                        {
                            hreflang: 'en',
                            url: 'https://example.test/en/about',
                        },
                        {
                            hreflang: 'x-default',
                            url: 'https://example.test/en/about',
                        },
                    ],
                },
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain(
            'rel="alternate" hrefLang="en" href="https://example.test/en/about"',
        );
        expect(html).toContain(
            'rel="alternate" hrefLang="x-default" href="https://example.test/en/about"',
        );
    });

    it('renders the not-found template with the page title and no body', () => {
        const NotFound = templates['not-found'];

        const html = renderToStaticMarkup(
            createElement(NotFound, {
                page: { ...page, title: 'Page not found' },
                body: null,
                children: [],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('<h1>Page not found</h1>');
        expect(html).not.toContain('data-layout');
    });

    it('renders the body HTML and the child page links', () => {
        const Home = templates.home;

        const html = renderToStaticMarkup(
            createElement(Home, {
                page,
                body: '<p>Hello body</p>',
                children: [{ title: 'Services', url: '/en/services' }],
                theme: { tokens: {} },
            }),
        );

        expect(html).toContain('class="theme-default__body"');
        expect(html).toContain('<p>Hello body</p>');
        expect(html).toContain('<a href="/en/services">Services</a>');
    });

    const labels = {
        blog: 'Blog',
        about_author: 'About the author',
        series: 'Series',
        previous: 'Newer posts',
        next: 'Older posts',
        empty: 'No posts yet.',
        read_more: 'Read more',
        by: 'Author',
        categories: 'Categories',
        tags: 'Tags',
        related: 'Related posts',
        previous_post: 'Previous post',
        next_post: 'Next post',
    };

    it('renders the blog list with links and the pagination', () => {
        const html = renderToStaticMarkup(
            createElement(templates['blog.index'], {
                page: { ...page, title: 'Blog' },
                theme: { tokens: {} },
                posts: [
                    {
                        title: 'First post',
                        subtitle: null,
                        excerpt: 'Short text',
                        url: '/en/blog/first-post',
                        cover: null,
                        published_at: '01.12.2026',
                        author_name: 'Aysel',
                    },
                ],
                pagination: {
                    current_page: 1,
                    last_page: 2,
                    previous_url: null,
                    next_url: '/en/blog?page=2',
                    label: 'Page 1 of 2',
                },
                labels,
            }),
        );

        expect(html).toContain('<a href="/en/blog/first-post">First post</a>');
        expect(html).toContain('Short text');
        expect(html).toContain('<a href="/en/blog?page=2">Older posts</a>');
        expect(html).not.toContain('Newer posts');
    });

    it('renders a post with its series box, author box, terms, navigation and related posts', () => {
        const html = renderToStaticMarkup(
            createElement(templates['blog.post'], {
                page,
                theme: { tokens: {} },
                post: {
                    title: 'Second part',
                    subtitle: null,
                    excerpt: null,
                    url: '/en/blog/second',
                    cover: null,
                    published_at: '01.12.2026',
                    view_count: 2,
                    views_label: '2 views',
                    author: {
                        name: 'Aysel',
                        bio: 'Writes code.',
                        avatar: null,
                    },
                    series: {
                        title: 'Basics',
                        label: 'Part 2 of 2',
                        parts: [
                            {
                                title: 'First part',
                                url: '/en/blog/first',
                                current: false,
                            },
                            {
                                title: 'Second part',
                                url: '/en/blog/second',
                                current: true,
                            },
                        ],
                    },
                    categories: [
                        { name: 'News', url: '/en/blog/category/news' },
                    ],
                    tags: [{ name: 'PHP', url: '/en/blog/tag/php' }],
                    related: [
                        {
                            title: 'Third post',
                            subtitle: null,
                            excerpt: null,
                            url: '/en/blog/third',
                            cover: null,
                            published_at: '02.12.2026',
                            author_name: null,
                        },
                    ],
                    previous: { title: 'First part', url: '/en/blog/first' },
                    next: null,
                },
                body: '<p>Post body</p>',
                labels,
            }),
        );

        expect(html).toContain('<h1>Second part</h1>');
        expect(html).toContain('Part 2 of 2');
        expect(html).toContain('<a href="/en/blog/first">First part</a>');
        expect(html).toContain('<span aria-current="page">Second part</span>');
        expect(html).toContain('<p>Post body</p>');
        expect(html).toContain('Writes code.');
        expect(html).toContain('2 views');
        expect(html).toContain('<a href="/en/blog/category/news">News</a>');
        expect(html).toContain('<a href="/en/blog/tag/php">PHP</a>');
        expect(html).toContain(
            '<a href="/en/blog/first">Previous post: First part</a>',
        );
        expect(html).not.toContain('Next post:');
        expect(html).toContain('<h2>Related posts</h2>');
        expect(html).toContain('<a href="/en/blog/third">Third post</a>');
    });
});
