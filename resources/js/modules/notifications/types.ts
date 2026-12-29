import type {
    NotificationAudienceEnum,
    NotificationChannelEnum,
    NotificationStatusEnum,
} from '@/types/generated';

export type NotificationRecord = {
    id: number;
    title: string;
    channels: NotificationChannelEnum[];
    audience: NotificationAudienceEnum;
    status: NotificationStatusEnum;
    scheduled_at: string | null;
    started_at: string | null;
    finished_at: string | null;
    created_at: string | null;
    deliveries_count: number;
    sent_count: number;
    failed_count: number;
    can: {
        update: boolean;
        delete: boolean;
        send: boolean;
        test: boolean;
        unschedule: boolean;
        cancel: boolean;
        retry: boolean;
    };
};
