import { router } from '@inertiajs/react';
import { History } from 'lucide-react';
import type { ResourceRowAction } from '@/components/resource/types';
import type { TranslateFn } from '@/hooks/use-translations';
import { index as activityLogIndex } from '@/routes/activity-logs';

/**
 * The "Activity" row action. It opens the activity log filtered to one record.
 * `subjectType` is the model class as the activity log stores it.
 */
export function activityLogAction<Row>(
    t: TranslateFn,
    subjectType: string,
    getSubjectId: (row: Row) => number,
): ResourceRowAction<Row> {
    return {
        key: 'logs',
        label: t('activity_logs.row_action'),
        icon: <History className="size-4" />,
        permission: 'activity-logs.index',
        onAction: (row) =>
            router.visit(
                activityLogIndex.url({
                    query: {
                        subject_type: subjectType,
                        subject_id: getSubjectId(row),
                    },
                }),
            ),
    };
}

const EVENT_LABEL_KEYS: Record<string, string> = {
    created: 'activity_logs.event_created',
    updated: 'activity_logs.event_updated',
    deleted: 'activity_logs.event_deleted',
    imported: 'activity_logs.event_imported',
    import_dump_dropped: 'activity_logs.event_import_dump_dropped',
    exported: 'activity_logs.event_exported',
    downloaded: 'activity_logs.event_downloaded',
    impersonated: 'activity_logs.event_impersonated',
    impersonation_stopped: 'activity_logs.event_impersonation_stopped',
    cms_exported: 'activity_logs.event_cms_exported',
    cms_imported: 'activity_logs.event_cms_imported',
    cms_export_failed: 'activity_logs.event_cms_export_failed',
    cms_import_failed: 'activity_logs.event_cms_import_failed',
};

/** The translated name of a logged event. An event with no translation shows as logged. */
export function activityEventLabel(
    t: TranslateFn,
    event: string | null,
): string {
    if (event === null) {
        return '—';
    }

    return Object.hasOwn(EVENT_LABEL_KEYS, event)
        ? t(EVENT_LABEL_KEYS[event])
        : event;
}
