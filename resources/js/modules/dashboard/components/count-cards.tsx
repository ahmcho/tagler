import { File, FileText, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Card, CardContent } from '@/components/tailgrids/core/card';
import { useTranslations } from '@/hooks/use-translations';
import { CONTENT } from '../lib/content';
import type { ContentKey, DashboardProps } from '../types';

const ICONS: Record<ContentKey, LucideIcon> = {
    users: Users,
    posts: FileText,
    pages: File,
};

/** The total of each content type, and how many of them are new in the period. */
export function CountCards({
    counts,
    timeline,
}: Pick<DashboardProps, 'counts' | 'timeline'>) {
    const t = useTranslations();

    return (
        <div className="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            {CONTENT.map(({ key, label }) => {
                const Icon = ICONS[key];
                const total = counts[key];

                if (total === undefined) {
                    return null;
                }

                const added = timeline.reduce(
                    (sum, point) => sum + (point[key] ?? 0),
                    0,
                );

                return (
                    <Card
                        key={key}
                        className="border border-base-200 py-6 md:min-w-0"
                    >
                        <CardContent className="flex items-start justify-between gap-4 px-6">
                            <div className="min-w-0">
                                <p className="text-sm font-medium">
                                    {t(label)}
                                </p>
                                <p className="mt-2 text-3xl font-semibold text-title-50">
                                    {total}
                                </p>
                                <p className="mt-2 text-sm">
                                    {t('dashboard.added_in_period', {
                                        count: added,
                                    })}
                                </p>
                            </div>
                            <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-badge-primary-background text-badge-primary-text">
                                <Icon className="size-6" aria-hidden />
                            </span>
                        </CardContent>
                    </Card>
                );
            })}
        </div>
    );
}
