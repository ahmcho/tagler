import { useCallback, useMemo, useState } from 'react';

export type SelectionKey = string | number;

export type SelectionState<Key extends SelectionKey> = {
    selected: ReadonlySet<Key>;
    count: number;
    isSelected: (key: Key) => boolean;
    toggle: (key: Key) => void;
    /** Checks or unchecks every key in the list, for a header checkbox. */
    toggleMany: (keys: Key[], checked: boolean) => void;
    /** True when the list is not empty and every key in it is checked. */
    allSelected: (keys: Key[]) => boolean;
    clear: () => void;
};

/** Returns a new set with `key` flipped. The input set is never changed. */
export function toggledKey<Key extends SelectionKey>(
    keys: ReadonlySet<Key>,
    key: Key,
): Set<Key> {
    const next = new Set(keys);

    if (next.has(key)) {
        next.delete(key);
    } else {
        next.add(key);
    }

    return next;
}

/** Returns a new set with every key in `list` added or removed. */
export function setKeysChecked<Key extends SelectionKey>(
    keys: ReadonlySet<Key>,
    list: Key[],
    checked: boolean,
): Set<Key> {
    const next = new Set(keys);

    list.forEach((key) => {
        if (checked) {
            next.add(key);
        } else {
            next.delete(key);
        }
    });

    return next;
}

/**
 * Checked rows for any list. The selection clears when `resetKey` changes, so a new folder, page
 * or filter starts with nothing checked. Pass a key that changes with the list's query.
 */
export function useSelection<Key extends SelectionKey>(
    resetKey: string,
): SelectionState<Key> {
    const [state, setState] = useState<{
        resetKey: string;
        keys: ReadonlySet<Key>;
    }>({ resetKey, keys: new Set() });

    // A stale selection from an older query is treated as empty until the next update replaces it.
    const keys = useMemo(
        () => (state.resetKey === resetKey ? state.keys : new Set<Key>()),
        [state, resetKey],
    );

    const update = useCallback(
        (change: (current: ReadonlySet<Key>) => Set<Key>) => {
            setState((previous) => ({
                resetKey,
                keys: change(
                    previous.resetKey === resetKey
                        ? previous.keys
                        : new Set<Key>(),
                ),
            }));
        },
        [resetKey],
    );

    const toggle = useCallback(
        (key: Key) => update((current) => toggledKey(current, key)),
        [update],
    );

    const toggleMany = useCallback(
        (list: Key[], checked: boolean) =>
            update((current) => setKeysChecked(current, list, checked)),
        [update],
    );

    const clear = useCallback(() => update(() => new Set()), [update]);

    return useMemo(
        () => ({
            selected: keys,
            count: keys.size,
            isSelected: (key: Key) => keys.has(key),
            toggle,
            toggleMany,
            allSelected: (list: Key[]) =>
                list.length > 0 && list.every((key) => keys.has(key)),
            clear,
        }),
        [keys, toggle, toggleMany, clear],
    );
}
