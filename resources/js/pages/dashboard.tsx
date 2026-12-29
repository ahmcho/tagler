import { Head, router, usePage } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
import { SelectField } from '@/components/select-field';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { ActivityChart } from '@/modules/dashboard/components/activity-chart';
import { CountCards } from '@/modules/dashboard/components/count-cards';
import { StatusBars } from '@/modules/dashboard/components/status-bars';
import { TimelineChart } from '@/modules/dashboard/components/timeline-chart';
import { TopPosts } from '@/modules/dashboard/components/top-posts';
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

                {hasCounts && (
                    <CountCards counts={counts} timeline={timeline} />
                )}

                <div className="grid gap-6 xl:grid-cols-2">
                    {hasCounts && (
                        <TimelineChart
                            counts={counts}
                            timeline={timeline}
                            className="xl:col-span-2"
                        />
                    )}
                    {hasStatuses && <StatusBars statuses={statuses} />}
                    {topPosts && <TopPosts posts={topPosts} />}
                    {activity && <ActivityChart activity={activity} />}
                    {mediaUsage && (
                        <MediaStorageDonut
                            usage={mediaUsage}
                            loading={false}
                            onRefresh={() =>
                                router.reload({ only: ['mediaUsage'] })
                            }
                        />
                    )}
                </div>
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
