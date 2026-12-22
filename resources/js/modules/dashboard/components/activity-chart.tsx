import { usePage } from '@inertiajs/react';
import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/tailgrids/core/chart';
import { useTranslations } from '@/hooks/use-translations';
import { formatBucket } from '../lib/format-bucket';
import type { ActivityPoint } from '../types';
import { DashboardCard } from './dashboard-card';

type Props = { activity: ActivityPoint[]; className?: string };

/** Activity log entries for each day or month. */
export function ActivityChart({ activity, className }: Props) {
    const { dateFormat } = usePage().props;
    const t = useTranslations();

    return (
        <DashboardCard
            title={t('dashboard.activity')}
            description={t('dashboard.activity_hint')}
            emptyText={
                activity.every((point) => point.entries === 0) &&
                t('dashboard.no_data')
            }
            className={className}
        >
            <ChartContainer
                width="100%"
                height={400}
                initialDimension={{ width: 600, height: 400 }}
            >
                <BarChart data={activity} margin={{ right: 12, top: 8 }}>
                    <CartesianGrid vertical={false} />
                    <XAxis
                        dataKey="date"
                        tickFormatter={(date: string) =>
                            formatBucket(date, dateFormat)
                        }
                        tickLine={false}
                        axisLine={false}
                        tickMargin={8}
                        minTickGap={24}
                    />
                    <YAxis
                        allowDecimals={false}
                        tickLine={false}
                        axisLine={false}
                        width={32}
                    />
                    <ChartTooltip
                        cursor={{ fill: 'var(--color-background-soft-200)' }}
                        content={
                            <ChartTooltipContent
                                labelFormatter={(label) =>
                                    formatBucket(String(label), dateFormat)
                                }
                            />
                        }
                    />
                    <Bar
                        dataKey="entries"
                        name={t('dashboard.activity_entries')}
                        fill="var(--color-chart-1)"
                        radius={[4, 4, 0, 0]}
                        maxBarSize={24}
                    />
                </BarChart>
            </ChartContainer>
        </DashboardCard>
    );
}
