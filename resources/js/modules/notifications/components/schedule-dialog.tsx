import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    DatePickerField,
    toCalendarDate,
} from '@/components/date-picker-field';
import { Button } from '@/components/tailgrids/core/button';
import {
    Dialog,
    DialogBody,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/tailgrids/core/dialog';
import { useTranslations } from '@/hooks/use-translations';
import { PublishTimeField } from '@/modules/pages/components/content-form-fields';
import { schedule } from '@/routes/notifications';

type Props = { id: number; isOpen: boolean; onClose: () => void };

function ScheduleForm({ id, onClose }: Omit<Props, 'isOpen'>) {
    const t = useTranslations();
    const { timeHourCycle, dateFormat } = usePage().props;
    const form = useForm({ publish_date: '', publish_time: '' });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(schedule.url(id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <form noValidate onSubmit={submit}>
            <DialogHeader>
                <DialogTitle>{t('notifications.schedule')}</DialogTitle>
                <DialogDescription>
                    {t('notifications.schedule_description')}
                </DialogDescription>
            </DialogHeader>

            <DialogBody className="flex flex-col gap-4">
                <DatePickerField
                    label={t('notifications.send_date')}
                    value={toCalendarDate(form.data.publish_date)}
                    onChange={(next) =>
                        form.setData('publish_date', next?.toString() ?? '')
                    }
                    displayFormat={dateFormat}
                    error={form.errors.publish_date}
                />
                <PublishTimeField
                    label={t('notifications.send_time')}
                    value={form.data.publish_time}
                    onChange={(next) => form.setData('publish_time', next)}
                    hourCycle={timeHourCycle}
                    error={form.errors.publish_time}
                />
            </DialogBody>

            <DialogFooter>
                <Button appearance="outline" onPress={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {t('notifications.schedule')}
                </Button>
            </DialogFooter>
        </form>
    );
}

/** Asks for the date and time of a send. The server reads both in the timezone of the settings. */
export function ScheduleDialog({ id, isOpen, onClose }: Props) {
    return (
        <Dialog
            isOpen={isOpen}
            isDismissable
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            {isOpen && <ScheduleForm id={id} onClose={onClose} />}
        </Dialog>
    );
}
