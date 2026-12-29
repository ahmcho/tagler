import { Head, router, usePage } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
import { SelectField } from '@/components/select-field';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { ActivityChart } from '@/modules/dashboard/components/activity-chart';
import { CountCards } from '@/modules/dashboard/components/count-cards';
import { SortableWidgets } from '@/modules/dashboard/components/sortable-widgets';
import { StatusBars } from '@/modules/dashboard/components/status-bars';
import { TimelineChart } from '@/modules/dashboard/components/timeline-chart';
import { TopPosts } from '@/modules/dashboard/components/top-posts';
import { useWidgetOrder } from '@/modules/dashboard/lib/widget-order';
import type { DashboardProps } from '@/modules/dashboard/types';
import { MediaStorageDonut } from '@/modules/media/components/media-storage-donut';
import { dashboard } from '@/routes';
import { DashboardPeriodEnum } from '@/types/generated';

export default function Dashboard({
    period,
    counts,
    timeline,
    statuses,
    topPosts,
    mediaUsage,
    activity,
}: DashboardProps) {
    const { auth } = usePage().props;
    const t = useTranslations();
    const [order, setOrder] = useWidgetOrder(auth.user.id);

    const hasCounts = Object.keys(counts).length > 0;
    const hasStatuses = Object.keys(statuses).length > 0;
    const hasPeriodData = hasCounts || activity !== null;

    return (
        <>
            <Head title={t('common.nav.dashboard')} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold text-title-50">
                            {t('dashboard.welcome_back', {
                                name: auth.user.name,
                            })}
                        </h1>
                        {!hasPeriodData && !mediaUsage && (
                            <p className="mt-1 text-sm text-text-100">
                                {t('dashboard.no_access')}
                            </p>
                        )}
                    </div>
                    {hasPeriodData && (
                        <div className="w-full sm:w-56">
                            <SelectField
                                label={t('dashboard.period')}
                                hideLabel
                                value={period}
                                options={Object.values(DashboardPeriodEnum).map(
                                    (value) => ({
                                        value,
                                        label: t(`dashboard.period_${value}`),
                                    }),
                                )}
                                onChange={(value) =>
                                    router.reload({
                                        data: { period: value },
                                        only: [
                                            'period',
                                            'timeline',
                                            'activity',
                                        ],
                                    })
                                }
                            />
                        </div>
                    )}
                </div>

                <SortableWidgets
                    order={order}
                    onOrderChange={setOrder}
                    widgets={{
                        counts: hasCounts && {
                            title: t('dashboard.totals'),
                            fullWidth: true,
                            isCardRow: true,
                            content: (
                                <CountCards
                                    counts={counts}
                                    timeline={timeline}
                                />
                            ),
                        },
                        timeline: hasCounts && {
                            title: t('dashboard.content_over_time'),
                            fullWidth: true,
                            content: (
                                <TimelineChart
                                    counts={counts}
                                    timeline={timeline}
                                />
                            ),
                        },
                        statuses: hasStatuses && {
                            title: t('dashboard.status_breakdown'),
                            content: <StatusBars statuses={statuses} />,
                        },
                        topPosts: topPosts && {
                            title: t('dashboard.top_posts'),
                            content: <TopPosts posts={topPosts} />,
                        },
                        activity: activity && {
                            title: t('dashboard.activity'),
                            content: <ActivityChart activity={activity} />,
                        },
                        mediaUsage: mediaUsage && {
                            title: t('media.storage_details'),
                            content: (
                                <MediaStorageDonut
                                    usage={mediaUsage}
                                    loading={false}
                                    onRefresh={() =>
                                        router.reload({ only: ['mediaUsage'] })
                                    }
                                />
                            ),
                        },
                    }}
                />
            </div>
        </>
    );
}

Dashboard.layout = (page: { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'common.nav.dashboard'),
            href: dashboard().url,
            icon: <LayoutGrid />,
        },
    ],
});
