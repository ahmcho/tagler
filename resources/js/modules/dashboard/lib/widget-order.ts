import { useSyncExternalStore } from 'react';

/** The dashboard widgets in their default order. */
export const WIDGETS = [
    'counts',
    'timeline',
    'statuses',
    'topPosts',
    'activity',
    'mediaUsage',
] as const;

export type WidgetId = (typeof WIDGETS)[number];

const listeners = new Set<() => void>();
/** Keeps the order until the page reloads when the browser blocks local storage. */
const unsaved = new Map<string, string>();

function subscribe(callback: () => void) {
    listeners.add(callback);

    return () => listeners.delete(callback);
}

function read(key: string): string | null {
    try {
        return unsaved.get(key) ?? localStorage.getItem(key);
    } catch {
        return null;
    }
}

function write(key: string, value: string): void {
    try {
        localStorage.setItem(key, value);
        unsaved.delete(key);
    } catch {
        unsaved.set(key, value);
    }

    listeners.forEach((listener) => listener());
}

/** Every widget exactly once: the stored ones first, then the ones that the stored value does not have. */
export function parseOrder(stored: string | null): WidgetId[] {
    let ids: unknown = null;

    try {
        ids = JSON.parse(stored ?? 'null');
    } catch {
        // The stored value is not JSON, so the default order applies.
    }

    const known = Array.isArray(ids)
        ? ids.filter((id): id is WidgetId => WIDGETS.includes(id))
        : [];

    return [...new Set([...known, ...WIDGETS])];
}

/** The widget order of one user in this browser. */
export function useWidgetOrder(userId: number) {
    const key = `dashboard-order:${userId}`;
    const stored = useSyncExternalStore(
        subscribe,
        () => read(key),
        () => null,
    );

    return [
        parseOrder(stored),
        (order: WidgetId[]) => write(key, JSON.stringify(order)),
    ] as const;
}
