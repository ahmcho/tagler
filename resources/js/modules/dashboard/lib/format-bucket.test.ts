import { expect, test } from 'vitest';
import { formatBucket } from './format-bucket';

test.each([
    ['d.m.Y', '05.12', '12.2026'],
    ['Y-m-d', '12-05', '2026-12'],
    ['d/m/Y', '05/12', '12/2026'],
    ['m/d/Y', '12/05', '12/2026'],
])('with the format %s a day is %s and a month is %s', (format, day, month) => {
    expect(formatBucket('2026-12-05', format)).toBe(day);
    expect(formatBucket('2026-12', format)).toBe(month);
});
