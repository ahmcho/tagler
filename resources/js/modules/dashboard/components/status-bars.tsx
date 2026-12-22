import { useTranslations } from '@/hooks/use-translations';
import { PostStatusEnum } from '@/types/generated';
import type { DashboardProps, StatusCounts } from '../types';
import { DashboardCard } from './dashboard-card';

const STATUSES = [
    {
        value: PostStatusEnum.Draft,
        label: 'common.draft',
        color: 'var(--color-chart-status-draft)',
    },
    {
        value: PostStatusEnum.Scheduled,
        label: 'common.scheduled',
        color: 'var(--color-chart-status-scheduled)',
    },
    {
        value: PostStatusEnum.Published,
        label: 'common.published',
        color: 'var(--color-chart-status-published)',
    },
];

/** One stacked bar for posts and one for pages. The counts are in the text, so the bar itself is decorative. */
export function StatusBars({ statuses }: Pick<DashboardProps, 'statuses'>) {
    const t = useTranslations();

    return (
        <DashboardCard
            title={t('dashboard.status_breakdown')}
            description={t('dashboard.status_breakdown_hint')}
        >
            <div className="flex flex-col gap-8">
                {statuses.posts && (
                    <StatusBar
                        label={t('dashboard.posts')}
                        counts={statuses.posts}
                    />
                )}
                {statuses.pages && (
                    <StatusBar
                        label={t('dashboard.pages')}
                        counts={statuses.pages}
                    />
                )}
            </div>
        </DashboardCard>
    );
}

function StatusBar({ label, counts }: { label: string; counts: StatusCounts }) {
    const t = useTranslations();
    const items = STATUSES.map((status) => ({
        ...status,
        count: counts[status.value] ?? 0,
    }));
    const total = items.reduce((sum, { count }) => sum + count, 0);

    return (
        <div>
            <div className="mb-2 flex justify-between text-sm font-medium text-title-50">
                <span>{label}</span>
                <span>{total}</span>
            </div>
            {total === 0 ? (
                <p className="text-sm">{t('dashboard.no_content')}</p>
            ) : (
                <>
                    <div
                        className="flex h-3 gap-0.5 overflow-hidden rounded-full"
                        aria-hidden
                    >
                        {items
                            .filter(({ count }) => count > 0)
                            .map(({ value, color, count }) => (
                                <span
                                    key={value}
                                    className="min-w-1"
                                    style={{
                                        flexGrow: count,
                                        flexBasis: 0,
                                        backgroundColor: color,
                                    }}
                                />
                            ))}
                    </div>
                    <ul className="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                        {items.map((item) => (
                            <li
                                key={item.value}
                                className="flex items-center gap-1.5"
                            >
                                <span
                                    className="size-2.5 rounded-full"
                                    style={{ backgroundColor: item.color }}
                                    aria-hidden
                                />
                                {t(item.label)}: {item.count}
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </div>
    );
}
