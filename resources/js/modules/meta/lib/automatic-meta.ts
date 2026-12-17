import { TwitterCardEnum } from '@/types/generated';

/**
 * The automatic text values of the meta form, computed live while the user edits the title and body.
 * `Tagler\Modules\Meta\Services\SeoMetaResolver::plainText()` is the server copy of these rules. Both run the cases in
 * tests/Fixtures/meta-plain-text.json, so the two cannot drift apart.
 */

/** The length of an automatic description, cut at a word end. */
export const DESCRIPTION_LENGTH = 160;

/** The title length search engines show before they cut it. A soft hint only. */
export const TITLE_HINT_LENGTH = 60;

/** Tags that end a block of text. They become a space, so the words on both sides do not run together. */
const BLOCK_TAGS =
    /<\/?(?:address|article|aside|blockquote|br|dd|div|dl|dt|figcaption|figure|footer|h[1-6]|header|hr|img|li|ol|p|pre|section|table|td|th|tr|ul)\b[^>]*>/gi;

const NAMED_ENTITIES: Record<string, string> = {
    amp: '&',
    lt: '<',
    gt: '>',
    quot: '"',
    apos: "'",
    nbsp: '\u00a0',
    mdash: '—',
    ndash: '–',
    hellip: '…',
    laquo: '«',
    raquo: '»',
    copy: '©',
};

/**
 * Decodes in one pass, as PHP's html_entity_decode does, so `&amp;lt;` stays `&lt;`.
 * ponytail: only the common named entities; PHP knows all of them. Editor output uses these, so add more when one shows up.
 */
function decodeEntities(text: string): string {
    return text.replace(
        /&(#x[0-9a-f]+|#\d+|[a-z]+);/gi,
        (entity, code: string) => {
            if (code[0] === '#') {
                const point =
                    code[1] === 'x' || code[1] === 'X'
                        ? parseInt(code.slice(2), 16)
                        : parseInt(code.slice(1), 10);

                return Number.isFinite(point) && point <= 0x10ffff
                    ? String.fromCodePoint(point)
                    : entity;
            }

            return NAMED_ENTITIES[code.toLowerCase()] ?? entity;
        },
    );
}

/**
 * HTML as plain text, cut to about `limit` characters at a word end with an ellipsis. Null when there is no text.
 * Lengths count characters (code points), as PHP's mb_strlen does.
 */
export function plainText(
    html: string | null | undefined,
    limit: number = DESCRIPTION_LENGTH,
): string | null {
    const text = decodeEntities(
        (html ?? '').replace(BLOCK_TAGS, ' ').replace(/<[^>]*>/g, ''),
    )
        .replace(/[\s\u00a0]+/g, ' ')
        .trim();

    if (text === '') {
        return null;
    }

    const characters = Array.from(text);

    if (characters.length <= limit) {
        return text;
    }

    let cut = characters.slice(0, limit).join('');
    const lastSpace = cut.lastIndexOf(' ');

    if (lastSpace > 0) {
        cut = cut.slice(0, lastSpace);
    }

    return cut.replace(/[\s,.;:!?\-–—]+$/u, '') + '…';
}

/**
 * Markdown as rough HTML-free text, for the live description only. The server renders the Markdown first.
 * ponytail: strips common syntax with regexes, so tables or HTML inside Markdown can differ from the saved value.
 */
export function markdownText(markdown: string): string {
    return markdown
        .replace(/!\[[^\]]*\]\([^)]*\)/g, ' ')
        .replace(/\[([^\]]*)\]\([^)]*\)/g, '$1')
        .replace(/^\s{0,3}(?:#{1,6}|>|[-*+]|\d+[.)])\s+/gm, '')
        .replace(/[*_~`]+/g, '')
        .replace(/\n+/g, ' ');
}

export type AutomaticMetaText = {
    seo_title: string;
    seo_description: string;
    /** The content title without the site name suffix. */
    og_title: string;
};

/** The automatic titles and description of one locale. The server sends the suffix; it is '' when none applies. */
export function automaticMetaText(content: {
    title: string;
    body: string;
    bodyFormat: 'html' | 'markdown';
    titleSuffix?: string;
}): AutomaticMetaText {
    const html =
        content.bodyFormat === 'markdown'
            ? markdownText(content.body)
            : content.body;

    const title = content.title.trim();

    return {
        seo_title: title === '' ? '' : title + (content.titleSuffix ?? ''),
        seo_description: plainText(html) ?? '',
        og_title: title,
    };
}

export type AutomaticTwitterMeta = {
    twitter_title: string;
    twitter_description: string;
    twitter_card: TwitterCardEnum;
};

/**
 * The automatic X (Twitter) values: the shown social title and description, and a large image card when there is an
 * image. `SeoMetaResolver::resolve()` holds the same rules, and SeoMetaResolverTest checks them on the server.
 */
export function automaticTwitterMeta(social: {
    title: string;
    description: string;
    hasImage: boolean;
}): AutomaticTwitterMeta {
    return {
        twitter_title: social.title,
        twitter_description: social.description,
        twitter_card: social.hasImage
            ? TwitterCardEnum.SummaryLargeImage
            : TwitterCardEnum.Summary,
    };
}
