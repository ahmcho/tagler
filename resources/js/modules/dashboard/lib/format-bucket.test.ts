import { expect, test } from 'vitest';
import { formatBucket } from './format-bucket';

test('a day shows as day and month', () => {
    expect(formatBucket('2026-12-05')).toBe('05.12');
});

test('a month shows as month and year', () => {
    expect(formatBucket('2026-12')).toBe('12.2026');
});
