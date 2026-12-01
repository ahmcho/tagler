import { describe, expect, it } from 'vitest';
import { setKeysChecked, toggledKey } from './use-selection';

describe('toggledKey', () => {
    it('adds a missing key and removes a present one', () => {
        const added = toggledKey(new Set(['file:1']), 'file:2');
        expect([...added]).toEqual(['file:1', 'file:2']);

        const removed = toggledKey(added, 'file:1');
        expect([...removed]).toEqual(['file:2']);
    });

    it('does not change the set it was given', () => {
        const original = new Set([1]);

        toggledKey(original, 2);

        expect([...original]).toEqual([1]);
    });
});

describe('setKeysChecked', () => {
    it('checks every key in the list', () => {
        const result = setKeysChecked(new Set<number>([9]), [1, 2], true);

        expect([...result].sort()).toEqual([1, 2, 9]);
    });

    it('unchecks every key in the list and keeps the rest', () => {
        const result = setKeysChecked(new Set([1, 2, 3]), [1, 2], false);

        expect([...result]).toEqual([3]);
    });
});
