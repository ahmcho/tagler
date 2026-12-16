/**
 * The contract between the CMS and a theme. A theme receives only these props. It never receives Eloquent models,
 * and it must not import from `@/modules/*` or `@/components/*`. Shared rendering comes from `@/theme/api`.
 */
import type { ComponentType } from 'react';

import type { TwitterCardEnum } from '@/types/generated';

export type ThemePage = {
    locale: string;
    title: string;
    subtitle: string | null;
    path: string;
    layout: string | null;
    /** The resolved search and sharing values. Every automatic value is already filled in by the server. */
    seo: ThemeSeo;
    /** The absolute address of this translation, or null when the page has none (for example the not-found page). */
    canonical_url: string | null;
    /** The hreflang links: one per translation plus `x-default`. Empty when the page has one translation. */
    alternates: ThemeAlternate[];
    /** The Open Graph locale, for example en_GB. */
    og_locale: string;
    /** The blog's RSS feed. Only blog pages have it. */
    feed?: { url: string; title: string };
    /** The `article:*` values. Only post pages have them. */
    article?: ThemeArticleMeta;
    /** The schema.org `BlogPosting` of a post. Only post pages have it. */
    json_ld?: Record<string, unknown>;
};

export type ThemeArticleMeta = {
    /** ISO 8601. */
    published_time: string;
    modified_time: string | null;
    author: string | null;
    /** The first category by name, or null. */
    section: string | null;
    tags: string[];
};

export type ThemeSeo = {
    title: string;
    description: string | null;
    /** Comma-separated keywords, or null when none are stored. */
    keywords: string | null;
    /** For example `noindex, nofollow`, or null when the page may be indexed and followed. */
    robots: string | null;
    og_type: string;
    og_title: string;
    og_description: string | null;
    og_image: ThemeSeoImage | null;
    twitter_card: TwitterCardEnum;
    twitter_title: string;
    twitter_description: string | null;
    twitter_image: string | null;
    /** The site's X handle with its `@`, or null. */
    twitter_site: string | null;
    site_name: string;
    /** Search engine verification codes by meta name. Only the server head renders them. */
    verification: Record<string, string>;
};

export type ThemeSeoImage = {
    url: string;
    alt: string;
    width: number | null;
    height: number | null;
};

export type ThemeAlternate = {
    hreflang: string;
    url: string;
};

export type ThemeChild = {
    title: string;
    url: string;
};

export type ThemeSettingsContext = {
    /** CSS custom properties from the theme settings, for example `--theme-primary-color`. */
    tokens: Record<string, string>;
};

export type ThemeTemplateProps = {
    page: ThemePage;
    theme: ThemeSettingsContext;
    /** Sanitised HTML written by the editor, or null when the locale has no body. Render it as is. */
    body: string | null;
    /** The live child pages of this page in the current locale. */
    children: ThemeChild[];
};

/** A public image with its alt text. Width and height are null when unknown. */
export type ThemeImage = {
    url: string;
    alt: string;
    width: number | null;
    height: number | null;
};

export type ThemeAuthor = {
    name: string;
    /** Plain text in the current locale, or null. */
    bio: string | null;
    avatar: ThemeImage | null;
};

/** The "Part N of M" box. It counts only the live parts that exist in the current locale. */
export type ThemeSeries = {
    title: string;
    /** For example "Part 2 of 5", already in the current locale. */
    label: string;
    parts: { title: string; url: string; current: boolean }[];
};

/** A link to the list of one category or tag, named in the current locale. */
export type ThemeTermLink = { name: string; url: string };

/** A link to another post. */
export type ThemePostLink = { title: string; url: string };

export type ThemePost = {
    title: string;
    subtitle: string | null;
    /** Plain text, or null. */
    excerpt: string | null;
    url: string;
    cover: ThemeImage | null;
    /** The publish date, formatted by the server. */
    published_at: string;
    view_count: number;
    /** For example "12 views", already in the current locale. */
    views_label: string;
    author: ThemeAuthor | null;
    series: ThemeSeries | null;
    /** Only the categories and tags that exist in the current locale. */
    categories: ThemeTermLink[];
    tags: ThemeTermLink[];
    /** Up to 3 other live posts: most shared tags first, then most shared categories, then newest. */
    related: ThemePostSummary[];
    /** The older live post in the list order, or null. */
    previous: ThemePostLink | null;
    /** The newer live post in the list order, or null. */
    next: ThemePostLink | null;
};

/** One post in the blog list. */
export type ThemePostSummary = {
    title: string;
    subtitle: string | null;
    excerpt: string | null;
    url: string;
    cover: ThemeImage | null;
    published_at: string;
    author_name: string | null;
};

export type ThemePagination = {
    current_page: number;
    last_page: number;
    /** The newer page, or null on the first page. */
    previous_url: string | null;
    /** The older page, or null on the last page. */
    next_url: string | null;
    /** For example "Page 2 of 4", already in the current locale. */
    label: string;
};

/** Words a blog template shows around the content, in the current locale. */
export type ThemeBlogLabels = {
    blog: string;
    about_author: string;
    series: string;
    previous: string;
    next: string;
    empty: string;
    read_more: string;
    by: string;
    categories: string;
    tags: string;
    related: string;
    previous_post: string;
    next_post: string;
};

/**
 * Props of the `blog.index` template: one page of the live posts in the current locale. The list of one category or
 * tag uses it too, with the term name as `page.title`.
 */
export type ThemeBlogIndexProps = {
    page: ThemePage;
    theme: ThemeSettingsContext;
    posts: ThemePostSummary[];
    pagination: ThemePagination;
    labels: ThemeBlogLabels;
};

/** Props of the `blog.post` template. */
export type ThemeBlogPostProps = {
    page: ThemePage;
    theme: ThemeSettingsContext;
    post: ThemePost;
    /** Sanitised HTML written by the editor, or null when the locale has no body. Render it as is. */
    body: string | null;
    labels: ThemeBlogLabels;
};

export type ThemeTemplate =
    | ComponentType<ThemeTemplateProps>
    | ComponentType<ThemeBlogIndexProps>
    | ComponentType<ThemeBlogPostProps>;

/** What a theme's entry module exports. Keys are template keys from theme.json. */
export type ThemeModule = {
    templates: Record<string, ThemeTemplate>;
};
