import { useForm, usePage } from '@inertiajs/react';
import { today } from '@internationalized/date';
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
import {
    ErrorMessage,
    PublishTimeField,
    StatusSelect,
} from '@/modules/pages/components/content-form-fields';
import type { ContentStatus } from '@/modules/pages/components/content-form-fields';
import {
    publishError,
    scheduleError,
    SERVER_TIME_ZONE,
} from '@/modules/pages/components/page-schedule';

type BatchStatusFormProps = {
    ids: (string | number)[];
    /** The POST address. It gets `ids`, `status`, `publish_date` and `publish_time`. */
    url: string;
    description: string;
    helpText: string;
    onClose: () => void;
    /** Runs after the server saved the change, before the dialog closes. */
    onSaved: () => void;
};

type BatchStatusDialogProps = Omit<BatchStatusFormProps, 'ids'> & {
    /** The checked rows, or null when the dialog is closed. */
    ids: (string | number)[] | null;
};

function BatchStatusForm({
    ids,
    url,
    description,
    helpText,
    onClose,
    onSaved,
}: BatchStatusFormProps) {
    const t = useTranslations();
    const { timeHourCycle, dateFormat } = usePage().props;
    const form = useForm({
        ids,
        status: 'draft' as ContentStatus,
        publish_date: '',
        publish_time: '',
    });
    const scheduleIssue = scheduleError(
        form.data.status,
        form.data.publish_date,
        form.data.publish_time,
    );

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(url, {
            preserveScroll: true,
            onSuccess: () => {
                onSaved();
                onClose();
            },
        });
    };

    return (
        <form noValidate onSubmit={submit}>
            <DialogHeader>
                <DialogTitle>{t('common.change_status')}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
            </DialogHeader>

            <DialogBody className="flex flex-col gap-4">
                <StatusSelect
                    value={form.data.status}
                    onChange={(status) => {
                        form.setData('status', status);
                        form.clearErrors();
                    }}
                    error={form.errors.status}
                    helpText={helpText}
                />

                {form.data.status === 'scheduled' && (
                    <>
                        <DatePickerField
                            label={t('common.publish_date')}
                            value={toCalendarDate(form.data.publish_date)}
                            onChange={(next) => {
                                form.setData(
                                    'publish_date',
                                    next ? next.toString() : '',
                                );
                                form.clearErrors('publish_date');
                            }}
                            minValue={today(SERVER_TIME_ZONE)}
                            displayFormat={dateFormat}
                            error={publishError(
                                form.errors.publish_date,
                                scheduleIssue,
                                'publish_date',
                                t,
                            )}
                        />
                        <PublishTimeField
                            value={form.data.publish_time}
                            onChange={(next) => {
                                form.setData('publish_time', next);
                                form.clearErrors('publish_time');
                            }}
                            hourCycle={timeHourCycle}
                            error={publishError(
                                form.errors.publish_time,
                                scheduleIssue,
                                'publish_time',
                                t,
                            )}
                        />
                    </>
                )}

                <ErrorMessage message={form.errors.ids} />
            </DialogBody>

            <DialogFooter>
                <Button appearance="outline" onPress={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {t('common.save')}
                </Button>
            </DialogFooter>
        </form>
    );
}

/** Sets one status on the checked rows of a list. Scheduled also asks for the publish date and time. */
export function BatchStatusDialog({ ids, ...props }: BatchStatusDialogProps) {
    return (
        <Dialog
            isOpen={ids !== null}
            isDismissable
            onOpenChange={(isOpen) => {
                if (!isOpen) {
                    props.onClose();
                }
            }}
        >
            {ids && <BatchStatusForm ids={ids} {...props} />}
        </Dialog>
    );
}
