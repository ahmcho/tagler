/**
 * The axis label of a day (`2026-12-22` gives `22.12`) or a month (`2026-12` gives `12.2026`). It uses numbers,
 * because Chrome has no Azerbaijani month names.
 */
export function formatBucket(bucket: string): string {
    return bucket.split('-').reverse().slice(0, 2).join('.');
}
