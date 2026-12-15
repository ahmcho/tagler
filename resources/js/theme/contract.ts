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

export type ThemeTemplate = ComponentType<ThemeTemplateProps>;

/** What a theme's entry module exports. Keys are template keys from theme.json. */
export type ThemeModule = {
    templates: Record<string, ThemeTemplate>;
};
