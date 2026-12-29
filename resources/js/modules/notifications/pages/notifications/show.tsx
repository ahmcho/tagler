import { router, usePoll } from '@inertiajs/react';
import {
    Bell,
    CalendarClock,
    CircleStop,
    Copy,
    MailCheck,
    Pencil,
    RotateCcw,
    Send,
    Undo2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { DataTableColumn } from '@/components/data-table';
import { ResourceActionButtons } from '@/components/resource/resource-action-buttons';
import { ResourceDetails } from '@/components/resource/resource-details';
import { ResourceIndexContent } from '@/components/resource/resource-index-content';
import { ResourcePage } from '@/components/resource/resource-page';
import type {
    ResourceActionOptions,
    ResourceQuery,
    ResourceRowAction,
} from '@/components/resource/types';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/tailgrids/core/card';
import { useAbility } from '@/hooks/use-ability';
import { translate, useTranslations } from '@/hooks/use-translations';
import type { Translations } from '@/hooks/use-translations';
import {
    DeliveryStatusBadge,
    NotificationStatusBadge,
} from '@/modules/notifications/components/notification-status-badge';
import { PushPreview } from '@/modules/notifications/components/push-preview';
import { ScheduleDialog } from '@/modules/notifications/components/schedule-dialog';
import type { NotificationRecord } from '@/modules/notifications/types';
import {
    cancel,
    duplicate,
    edit,
    index,
    preview,
    retry,
    send,
    show,
    test,
    unschedule,
} from '@/routes/notifications';
import {
    DeliveryStatusEnum,
    NotificationChannelEnum,
    NotificationStatusEnum,
} from '@/types/generated';

type Counts<Key extends string> = Partial<Record<Key, number>>;

type DeliveryRecord = {
    id: number;
    subscriber_id: number | null;
    email: string | null;
    channel: NotificationChannelEnum;
    status: DeliveryStatusEnum;
    error: string | null;
    sent_at: string | null;
};

type NotificationDetails = NotificationRecord & {
    url: string | null;
    push_text: string | null;
    author: string | null;
};

type Props = {
    notification: NotificationDetails;
    /** Channel => subscribers that a send reaches now. Null after the send started. */
    recipients: Counts<NotificationChannelEnum> | null;
    totals: Partial<
        Record<NotificationChannelEnum, Counts<DeliveryStatusEnum>>
    >;
    deliveries: {
        data: DeliveryRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: ResourceQuery;
};

const POLL_MS = 10000;

export default function Show({
    notification,
    recipients,
    totals,
    deliveries,
    filters,
}: Props) {
    const t = useTranslations();
    const canCreate = useAbility()('notifications.store');
    const [isScheduling, setIsScheduling] = useState(false);
    const { can, channels, status } = notification;
    const isSending = status === NotificationStatusEnum.Sending;
    const { start, stop } = usePoll(
        POLL_MS,
        { only: ['notification', 'totals', 'deliveries'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (isSending) {
            start();
        }

        return stop;
    }, [isSending, start, stop]);

    const channelName = (channel: NotificationChannelEnum) =>
        t(`notifications.channel_names.${channel}`);
    const recipientText = channels
        .map(
            (channel) =>
                `${channelName(channel)} ${recipients?.[channel] ?? 0}`,
        )
        .join(', ');
    const post =
        (url: string) =>
        (_target: NotificationRecord, options: ResourceActionOptions) =>
            router.post(
                url,
                {},
                { preserveScroll: true, onFinish: options.onFinish },
            );

    const actions: (ResourceRowAction<NotificationRecord> | false)[] = [
        canCreate && {
            key: 'duplicate',
            label: t('notifications.duplicate'),
            icon: <Copy />,
            onAction: post(duplicate.url(notification.id)),
        },
        can.update && {
            key: 'edit',
            label: t('common.edit'),
            icon: <Pencil />,
            onAction: () => router.visit(edit.url(notification.id)),
        },
        can.test &&
            channels.includes(NotificationChannelEnum.Email) && {
                key: 'test',
                label: t('notifications.test'),
                icon: <MailCheck />,
                onAction: post(test.url(notification.id)),
            },
        can.unschedule && {
            key: 'unschedule',
            label: t('notifications.unschedule'),
            icon: <Undo2 />,
            onAction: post(unschedule.url(notification.id)),
        },
        can.send && {
            key: 'schedule',
            label: t('notifications.schedule'),
            icon: <CalendarClock />,
            onAction: () => setIsScheduling(true),
        },
        can.send && {
            key: 'send',
            label: t('notifications.send'),
            icon: <Send />,
            tone: 'success',
            confirm: {
                title: t('notifications.send_title'),
                description: () =>
                    t('notifications.send_description', {
                        recipients: recipientText,
                    }),
                confirmLabel: t('notifications.send'),
                icon: <Send />,
            },
            onAction: post(send.url(notification.id)),
        },
        can.retry && {
            key: 'retry',
            label: t('notifications.retry'),
            icon: <RotateCcw />,
            onAction: post(retry.url(notification.id)),
        },
        can.cancel && {
            key: 'cancel',
            label: t('notifications.cancel'),
            icon: <CircleStop />,
            tone: 'danger',
            confirm: {
                title: t('notifications.cancel_title'),
                description: () => t('notifications.cancel_description'),
                confirmLabel: t('notifications.cancel'),
                icon: <CircleStop />,
                tone: 'danger',
            },
            onAction: post(cancel.url(notification.id)),
        },
    ];

    const totalsText = (channel: NotificationChannelEnum) =>
        Object.values(DeliveryStatusEnum)
            .filter((value) => (totals[channel]?.[value] ?? 0) > 0)
            .map(
                (value) =>
                    `${t(`notifications.delivery_statuses.${value}`)}: ${totals[channel]?.[value]}`,
            )
            .join(', ');

    const columns: DataTableColumn<DeliveryRecord>[] = [
        {
            key: 'subscriber',
            header: t('notifications.subscriber'),
            cell: (row) =>
                row.email ??
                (row.subscriber_id === null
                    ? t('notifications.deleted_subscriber')
                    : `${t('subscribers.anonymous')} #${row.subscriber_id}`),
        },
        {
            key: 'channel',
            header: t('notifications.channel'),
            cell: (row) => channelName(row.channel),
        },
        {
            key: 'status',
            header: t('common.status'),
            sortable: true,
            cell: (row) => <DeliveryStatusBadge status={row.status} />,
        },
        {
            key: 'sent_at',
            header: t('notifications.sent_at'),
            sortable: true,
            cell: (row) => row.sent_at,
        },
        {
            key: 'error',
            header: t('notifications.error'),
            cell: (row) => (
                <span className="break-words whitespace-normal">
                    {row.error}
                </span>
            ),
        },
    ];

    return (
        <ResourcePage
            title={notification.title}
            actions={
                <ResourceActionButtons
                    actions={actions.filter((action) => action !== false)}
                    target={notification}
                />
            }
        >
            <ResourceDetails
                items={[
                    {
                        label: t('common.status'),
                        value: <NotificationStatusBadge status={status} />,
                    },
                    {
                        label: t('notifications.channels'),
                        value: channels.map(channelName).join(', '),
                    },
                    {
                        label: t('notifications.audience'),
                        value: t(
                            `notifications.audiences.${notification.audience}`,
                        ),
                    },
                    ...(recipients
                        ? [
                              {
                                  label: t('notifications.recipients_now'),
                                  value: recipientText,
                              },
                          ]
                        : channels.map((channel) => ({
                              label: `${t('notifications.deliveries')}: ${channelName(channel)}`,
                              value: totalsText(channel) || '0',
                          }))),
                    ...(
                        [
                            ['url', notification.url],
                            ['scheduled_at', notification.scheduled_at],
                            ['started_at', notification.started_at],
                            ['finished_at', notification.finished_at],
                            ['author', notification.author],
                        ] as const
                    )
                        .filter(([, value]) => value !== null)
                        .map(([key, value]) => ({
                            label: t(`notifications.${key}`),
                            value: <span className="break-words">{value}</span>,
                        })),
                ]}
            />

            {channels.includes(NotificationChannelEnum.Push) && (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('notifications.push_preview')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <PushPreview
                            title={notification.title}
                            text={notification.push_text ?? ''}
                        />
                    </CardContent>
                </Card>
            )}

            {channels.includes(NotificationChannelEnum.Email) && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {t('notifications.email_preview')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <iframe
                            src={preview.url(notification.id)}
                            title={t('notifications.email_preview')}
                            sandbox=""
                            className="h-120 w-full rounded-lg border border-base-200 bg-white"
                        />
                    </CardContent>
                </Card>
            )}

            {recipients === null && (
                <ResourceIndexContent<DeliveryRecord>
                    caption={t('notifications.deliveries')}
                    indexUrl={show.url(notification.id)}
                    dataKey="deliveries"
                    query={filters}
                    pagination={{
                        currentPage: deliveries.current_page,
                        lastPage: deliveries.last_page,
                        total: deliveries.total,
                    }}
                    rows={deliveries.data}
                    columns={columns}
                    getRowId={(row) => row.id}
                    emptyState={t('notifications.deliveries_empty')}
                    filters={{
                        title: t('notifications.filter_deliveries_title'),
                        description: t(
                            'notifications.filter_deliveries_description',
                        ),
                        fields: [
                            {
                                type: 'select',
                                name: 'status',
                                label: t('common.status'),
                                allLabel: t('common.all_statuses'),
                                options: Object.values(DeliveryStatusEnum).map(
                                    (value) => ({
                                        value,
                                        label: t(
                                            `notifications.delivery_statuses.${value}`,
                                        ),
                                    }),
                                ),
                            },
                            {
                                type: 'select',
                                name: 'channel',
                                label: t('notifications.channel'),
                                allLabel: t('notifications.all_channels'),
                                options: channels.map((value) => ({
                                    value,
                                    label: channelName(value),
                                })),
                            },
                        ],
                    }}
                />
            )}

            <ScheduleDialog
                id={notification.id}
                isOpen={isScheduling}
                onClose={() => setIsScheduling(false)}
            />
        </ResourcePage>
    );
}

Show.layout = ({
    notification,
    translations,
}: Props & { translations: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(translations, 'notifications.title'),
            href: index.url(),
            icon: <Bell />,
        },
        { title: notification.title, href: show.url(notification.id) },
    ],
});
