import { Head } from '@inertiajs/react';
import { History } from 'lucide-react';
import { ResourceDetails } from '@/components/resource/resource-details';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import { activityEventLabel } from '@/modules/auth/components/activity-log-action';
import { index, show } from '@/routes/activity-logs';

type ActivityLogDetail = {
    id: string;
    event: string | null;
    description: string | null;
    subject_type: string | null;
    subject_id: number | null;
    causer: string | null;
    causer_id: number | null;
    ip_address: string | null;
    changes: {
        attributes?: Record<string, unknown>;
        old?: Record<string, unknown>;
    };
    created_at: string;
};

type Props = {
    log: ActivityLogDetail;
};

function formatValue(value: unknown, emptyText: string): string {
    if (value === '') {
        return emptyText;
    }

    return typeof value === 'string' ? value : JSON.stringify(value);
}

function ChangeDiff({
    previous,
    current,
}: {
    previous: { exists: boolean; value: unknown };
    current: { exists: boolean; value: unknown };
}) {
    const t = useTranslations();

    return (
        <div className="space-y-1 font-mono text-xs break-all whitespace-pre-wrap">
            {previous.exists && (
                <div className="rounded-md bg-red-50 px-2 py-1 text-red-700 dark:bg-red-500/10 dark:text-red-400">
                    <span className="select-none">− </span>
                    {formatValue(
                        previous.value,
                        t('activity_logs.empty_value'),
                    )}
                </div>
            )}
            {current.exists && (
                <div className="rounded-md bg-green-50 px-2 py-1 text-green-700 dark:bg-green-500/10 dark:text-green-400">
                    <span className="select-none">+ </span>
                    {formatValue(current.value, t('activity_logs.empty_value'))}
                </div>
            )}
        </div>
    );
}

export default function Show({ log }: Props) {
    const t = useTranslations();
    const previousValues = log.changes.old ?? {};
    const currentValues = log.changes.attributes ?? {};
    const changedNames = [
        ...new Set([
            ...Object.keys(previousValues),
            ...Object.keys(currentValues),
        ]),
    ];

    const changeItems = changedNames.map((name) => ({
        label: name,
        value: (
            <ChangeDiff
                previous={{
                    exists: name in previousValues,
                    value: previousValues[name],
                }}
                current={{
                    exists: name in currentValues,
                    value: currentValues[name],
                }}
            />
        ),
    }));

    return (
        <>
            <Head
                title={`${t('activity_logs.show_prefix')}${log.id} ${activityEventLabel(t, log.event)}`}
            />

            <div className="space-y-6">
                <ResourceDetails
                    items={[
                        {
                            label: t('activity_logs.date'),
                            value: log.created_at,
                        },
                        {
                            label: t('activity_logs.event'),
                            value: activityEventLabel(t, log.event),
                        },
                        {
                            label: t('activity_logs.subject_type'),
                            value: log.subject_type ?? '—',
                        },
                        {
                            label: t('activity_logs.subject_id'),
                            value: log.subject_id ?? '—',
                        },
                        {
                            label: t('activity_logs.causer'),
                            value: log.causer ?? '—',
                        },
                        {
                            label: t('activity_logs.ip_address'),
                            value: log.ip_address ?? '—',
                        },
                    ]}
                />

                <ResourceDetails
                    title={t('activity_logs.changes')}
                    items={
                        changeItems.length > 0
                            ? changeItems
                            : [
                                  {
                                      label: t('activity_logs.attribute'),
                                      value: t('activity_logs.no_changes'),
                                  },
                              ]
                    }
                />
            </div>
        </>
    );
}

Show.layout = (page: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(page.translations, 'activity_logs.title'),
            href: index.url(),
            icon: <History />,
        },
        {
            title: activityEventLabel(
                (key) => translate(page.translations, key),
                page.log.event,
            ),
            href: show.url(page.log.id),
        },
    ],
});
