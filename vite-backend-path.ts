import type { Plugin } from 'vite';

/** Exported for the unit test. Returns null when the file has no admin URL. */
export const translateBackendUrls = (code: string): string | null => {
    const translated = code.replace(
        /\burl: ('\/admin(?:[/?][^']*)?')/g,
        'get url() { return backendUrl($1) }',
    );

    return translated === code
        ? null
        : `import { backendUrl } from '@/lib/backend-path';${translated}`;
};

/**
 * Wayfinder writes `/admin/...` into its files at build time, but an admin can change that segment in the settings. This
 * makes each generated URL read the segment when it is used.
 */
export const backendPath = (): Plugin => ({
    name: 'tagler-backend-path',
    enforce: 'pre',
    transform(code, id) {
        if (
            !/\/resources\/js\/(actions|routes)\/.*\.ts$/.test(id.split('?')[0])
        ) {
            return null;
        }

        const translated = translateBackendUrls(code);

        return translated === null ? null : { code: translated, map: null };
    },
});
