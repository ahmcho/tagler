import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

/** The `translations` lang group, which `HandleInertiaRequests` shares on every page, for example `{ common: {...}, themes: {...} }`. */
export type Translations = Record<string, unknown>;

export type TranslateFn = (
    key: string,
    replace?: Record<string, string | number>,
) => string;

/**
 * Looks up a dotted key, as Laravel's `__()` does, and fills `:name` placeholders. A missing key returns the key,
 * so a gap shows in the UI instead of an empty label.
 */
export function translate(
    translations: Translations | undefined,
    key: string,
    replace: Record<string, string | number> = {},
): string {
    const line = key
        .split('.')
        .reduce<unknown>(
            (group, part) =>
                group !== null && typeof group === 'object'
                    ? (group as Record<string, unknown>)[part]
                    : undefined,
            translations,
        );

    if (typeof line !== 'string') {
        return key;
    }

    // Longest names first, as Laravel does, so `:names` is not cut by `:name`.
    return Object.entries(replace)
        .sort(([first], [second]) => second.length - first.length)
        .reduce(
            (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
            line,
        );
}

/** Reads the page's `translations` prop. Use `translate()` where hooks cannot run, such as a page's `layout`. */
export function useTranslations(): TranslateFn {
    const { translations } = usePage().props;

    // Stable while the prop is, so `t` can go in dependency arrays.
    return useCallback(
        (key, replace) => translate(translations, key, replace),
        [translations],
    );
}
