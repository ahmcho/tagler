import { usePage } from '@inertiajs/react';
import { CartesianGrid, Line, LineChart, XAxis, YAxis } from 'recharts';
import {
    ChartContainer,
    ChartLegend,
    ChartLegendContent,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/tailgrids/core/chart';
import { useTranslations } from '@/hooks/use-translations';
import { CONTENT } from '../lib/content';
import { formatBucket } from '../lib/format-bucket';
import type { DashboardProps } from '../types';
import { DashboardCard } from './dashboard-card';

/** New users, posts and pages for each day or month. */
export function TimelineChart({
    counts,
    timeline,
    className,
}: Pick<DashboardProps, 'counts' | 'timeline'> & { className?: string }) {
    const { dateFormat } = usePage().props;
    const t = useTranslations();
    const series = CONTENT.filter(({ key }) => counts[key] !== undefined);
    const isEmpty = timeline.every((point) =>
        series.every(({ key }) => !point[key]),
    );

    return (
        <DashboardCard
            title={t('dashboard.content_over_time')}
            description={t('dashboard.content_over_time_hint')}
            emptyText={isEmpty && t('dashboard.no_data')}
            className={className}
        >
            <ChartContainer
                width="100%"
                height={300}
                initialDimension={{ width: 600, height: 300 }}
            >
                <LineChart data={timeline} margin={{ right: 12, top: 8 }}>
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
                        content={
                            <ChartTooltipContent
                                labelFormatter={(label) =>
                                    formatBucket(String(label), dateFormat)
                                }
                            />
                        }
                    />
                    <ChartLegend
                        itemSorter={null}
                        content={<ChartLegendContent />}
                    />
                    {series.map(({ key, label, color }) => (
                        <Line
                            key={key}
                            dataKey={key}
                            name={t(label)}
                            stroke={color}
                            strokeWidth={2}
                            dot={false}
                            activeDot={{ r: 4 }}
                            type="linear"
                        />
                    ))}
                </LineChart>
            </ChartContainer>
        </DashboardCard>
    );
}
