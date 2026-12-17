/** A language of the admin interface, as `HandleInertiaRequests` shares it. */
export type SupportedLocale = {
    code: string;
    name: string;
    /** ISO country code of the flag, for example `GB`. */
    country: string | null;
};
