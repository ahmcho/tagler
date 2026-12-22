import { usePage } from '@inertiajs/react';
import { today } from '@internationalized/date';
import {
    DatePickerField,
    toCalendarDate,
} from '@/components/date-picker-field';
import { useTranslations } from '@/hooks/use-translations';
import {
    PublishTimeField,
    StatusSelect,
} from '@/modules/pages/components/content-form-fields';
import type { ContentStatus } from '@/modules/pages/components/content-form-fields';
import {
    publishError,
    scheduleError,
    SERVER_TIME_ZONE,
} from '@/modules/pages/components/page-schedule';

type PublishData = {
    status: ContentStatus;
    /** Publish date as `YYYY-MM-DD`, or empty. */
    publish_date: string;
    /** Publish time as `HH:mm` (24-hour), or empty. */
    publish_time: string;
};

type Props = {
    data: PublishData;
    errors: Partial<Record<keyof PublishData, string>>;
    /** Gets the changed values and the fields whose errors no longer apply. */
    onChange: (
        values: Partial<PublishData>,
        staleErrors: ('publish_date' | 'publish_time')[],
    ) => void;
    statusHelp: string;
};

/** The status, publish date and publish time of a page or post form. */
export function PublishFields({ data, errors, onChange, statusHelp }: Props) {
    const t = useTranslations();
    const { timeHourCycle, dateFormat } = usePage().props;
    const scheduleIssue = scheduleError(
        data.status,
        data.publish_date,
        data.publish_time,
    );

    return (
        <>
            <StatusSelect
                value={data.status}
                onChange={(status) =>
                    onChange({ status }, ['publish_date', 'publish_time'])
                }
                error={errors.status}
                helpText={statusHelp}
            />

            <DatePickerField
                label={t('common.publish_date')}
                value={toCalendarDate(data.publish_date)}
                onChange={(next) =>
                    onChange({ publish_date: next ? next.toString() : '' }, [
                        'publish_date',
                    ])
                }
                minValue={
                    data.status === 'scheduled'
                        ? today(SERVER_TIME_ZONE)
                        : undefined
                }
                displayFormat={dateFormat}
                error={publishError(
                    errors.publish_date,
                    scheduleIssue,
                    'publish_date',
                    t,
                )}
            />

            <PublishTimeField
                value={data.publish_time}
                onChange={(next) =>
                    onChange({ publish_time: next }, ['publish_time'])
                }
                hourCycle={timeHourCycle}
                error={publishError(
                    errors.publish_time,
                    scheduleIssue,
                    'publish_time',
                    t,
                )}
            />
        </>
    );
}
