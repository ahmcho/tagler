import { describe, expect, it } from 'vitest';
import { parseOrder, WIDGETS } from './widget-order';

describe('parseOrder', () => {
    it.each([null, '', '{bad', 'null', '{}', '5'])(
        'gives the default order for %j',
        (stored) => {
            expect(parseOrder(stored)).toEqual([...WIDGETS]);
        },
    );

    it('keeps a stored order', () => {
        const order = [...WIDGETS].reverse();

        expect(parseOrder(JSON.stringify(order))).toEqual(order);
    });

    it('drops unknown and repeated ids and adds the missing ones at the end', () => {
        expect(
            parseOrder('["activity", "removed", 7, "counts", "activity"]'),
        ).toEqual([
            'activity',
            'counts',
            'timeline',
            'statuses',
            'topPosts',
            'mediaUsage',
        ]);
    });
});
