/**
 * The label of a day (`2026-12-22`) or a month (`2026-12`) in the date format of the settings, for example `d.m.Y`.
 * A day has no year (`22.12`) and a month has no day (`12.2026`). It uses numbers, because Chrome has no Azerbaijani
 * month names.
 */
export function formatBucket(bucket: string, dateFormat: string): string {
    const [Y, m, d] = bucket.split('-');
    const values: Record<string, string> = d ? { d, m } : { m, Y };
    const separator = dateFormat.replace(/[dmY]/g, '').charAt(0);

    return dateFormat
        .split(separator)
        .filter((token) => token in values)
        .map((token) => values[token])
        .join(separator);
}
