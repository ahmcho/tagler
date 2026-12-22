import type { ContentKey } from '../types';

/** The content types in display order. Each one keeps its color when another one is hidden. */
export const CONTENT: { key: ContentKey; label: string; color: string }[] = [
    { key: 'users', label: 'dashboard.users', color: 'var(--color-chart-1)' },
    { key: 'posts', label: 'dashboard.posts', color: 'var(--color-chart-2)' },
    { key: 'pages', label: 'dashboard.pages', color: 'var(--color-chart-3)' },
];
