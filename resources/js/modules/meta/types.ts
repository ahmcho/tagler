import type { TwitterCardEnum } from '@/types/generated';

/** One locale's stored meta as the form edits it. Null means "use the automatic value". Images are media uuids. */
export type SeoMetaFormData = {
    seo_title: string | null;
    seo_description: string | null;
    og_title: string | null;
    og_description: string | null;
    og_image: string | null;
    og_image_alt: string | null;
    twitter_image: string | null;
    twitter_title: string | null;
    twitter_description: string | null;
    twitter_card: TwitterCardEnum | null;
    keywords: string | null;
    canonical_url: string | null;
    noindex: boolean;
    nofollow: boolean;
};

/** The image the page gets when no custom image is chosen. */
export type SeoMetaAutomaticImage = {
    id: string;
    url: string | null;
    alt: string | null;
    source: 'featured' | 'default';
};

/** The automatic values the server sends for one locale. */
export type SeoMetaAutomatic = {
    seo_title: string;
    seo_description: string;
    og_title: string;
    og_description: string;
    og_image: SeoMetaAutomaticImage | null;
    canonical_url: string;
    /** " | Site name" after the automatic search title, or '' when none applies. */
    title_suffix: string;
};

/** The `meta.form` strings in the request language. */
export type SeoMetaStrings = Record<string, string>;
