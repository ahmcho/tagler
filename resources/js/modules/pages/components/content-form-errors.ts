/** Which tab, and which language in it, shows a validation error of the page and post forms. */

export type ContentFormTab = 'content' | 'search' | 'code' | 'social';

const TAB_ORDER: ContentFormTab[] = ['content', 'search', 'code', 'social'];

function tabOf(errorKey: string): ContentFormTab {
    if (errorKey === 'code') {
        return 'code';
    }

    if (errorKey === 'social_network' || errorKey === 'social_url') {
        return 'social';
    }

    return /^translations\.[^.]+\.meta(\.|$)/.test(errorKey)
        ? 'search'
        : 'content';
}

function localeOf(errorKey: string): string | null {
    return /^translations\.([^.]+)/.exec(errorKey)?.[1] ?? null;
}

/** The errors that one tab shows. */
export function errorsOfTab(
    errors: object,
    tab: ContentFormTab,
): Record<string, string> {
    return Object.fromEntries(
        Object.entries(errors).filter(([key]) => tabOf(key) === tab),
    );
}

/**
 * The first tab with an error and the language to open in it. The active language stays when it, or a field
 * outside the languages, has an error in that tab. Null when there are no errors.
 */
export function firstErrorLocation(
    errors: object,
    activeLocale: string,
): { tab: ContentFormTab; locale: string } | null {
    for (const tab of TAB_ORDER) {
        const locales = Object.keys(errorsOfTab(errors, tab)).map(localeOf);

        if (locales.length > 0) {
            const staysOnLocale =
                locales.includes(null) || locales.includes(activeLocale);

            return {
                tab,
                locale: staysOnLocale
                    ? activeLocale
                    : (locales[0] ?? activeLocale),
            };
        }
    }

    return null;
}
